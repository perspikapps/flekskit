const API = 'https://api.github.com';

function resolveToken(explicitToken) {
    const token = explicitToken || process.env.GITHUB_TOKEN || process.env.GH_TOKEN;

    if (!token) {
        throw new Error('No GitHub token available. Set GITHUB_TOKEN (or GH_TOKEN) in the MCP server environment, or pass `token` explicitly. The token needs the "actions:write" permission (or classic "repo"/"workflow" scope) on the target repository.');
    }

    return token;
}

async function githubRequest(token, method, path, body) {
    const response = await fetch(`${API}${path}`, {
        method,
        headers: {
            Authorization: `Bearer ${token}`,
            Accept: 'application/vnd.github+json',
            'X-GitHub-Api-Version': '2022-11-28',
            ...(body ? { 'Content-Type': 'application/json' } : {}),
        },
        body: body ? JSON.stringify(body) : undefined,
    });

    if (!response.ok) {
        const text = await response.text().catch(() => '');
        throw new Error(`GitHub API ${method} ${path} failed: ${response.status} ${response.statusText} ${text}`);
    }

    if (response.status === 204) {
        return null;
    }

    return response.json();
}

function sleep(ms) {
    return new Promise((r) => setTimeout(r, ms));
}

/**
 * Dispatches the klick-deploy `deploy.yml` GitHub Actions workflow for a
 * given branch/ref via `workflow_dispatch`. This is a REAL deployment: it
 * will run `dep deploy` against whichever hosts match the resolved
 * environment/selector, using the repository's configured SSH secrets.
 *
 * The dispatch endpoint returns no run id, so this makes a best-effort
 * attempt to locate the newly created run (a few seconds of polling) so the
 * caller gets something actionable back immediately; if it can't be found in
 * time, check the repository's Actions tab shortly after.
 *
 * @param {object} params
 * @param {string} params.owner
 * @param {string} params.repo
 * @param {string} params.ref Branch (or tag) to dispatch the workflow against.
 * @param {string} [params.environment] Forwarded as the `environment` workflow input.
 * @param {string} [params.branchScope] Forwarded as the `branch-scope` workflow input.
 * @param {string} [params.selector] Forwarded as the `selector` workflow input.
 * @param {string} [params.workflowFile]
 * @param {string} [params.token]
 */
export async function triggerDeploy({
    owner,
    repo,
    ref,
    environment = '',
    branchScope = '',
    selector = 'all',
    workflowFile = 'deploy.yml',
    token,
}) {
    if (!owner || !repo || !ref) {
        throw new Error('`owner`, `repo`, and `ref` are all required.');
    }

    const resolvedToken = resolveToken(token);
    // created_at has second precision: truncate so a run created within the
    // same second as the dispatch still matches.
    const dispatchedAt = new Date(Math.floor(Date.now() / 1000) * 1000);

    await githubRequest(resolvedToken, 'POST', `/repos/${owner}/${repo}/actions/workflows/${workflowFile}/dispatches`, {
        ref,
        inputs: {
            environment,
            'branch-scope': branchScope,
            selector,
        },
    });

    // Best-effort: find the run this dispatch just created.
    for (let attempt = 0; attempt < 5; attempt++) {
        await sleep(2_000);

        const runs = await githubRequest(
            resolvedToken,
            'GET',
            `/repos/${owner}/${repo}/actions/workflows/${workflowFile}/runs?event=workflow_dispatch&branch=${encodeURIComponent(ref)}&per_page=5`
        );

        const match = runs?.workflow_runs?.find((run) => new Date(run.created_at) >= dispatchedAt);

        if (match) {
            return {
                dispatched: true,
                ref,
                environment,
                branchScope,
                run: {
                    id: match.id,
                    status: match.status,
                    conclusion: match.conclusion,
                    htmlUrl: match.html_url,
                },
            };
        }
    }

    return {
        dispatched: true,
        ref,
        environment,
        branchScope,
        run: null,
        note: 'Workflow dispatched, but the run could not be located yet. Call get_deploy_status shortly, or check the repository\'s Actions tab.',
    };
}

/**
 * Fetches the status of a specific GitHub Actions workflow run.
 */
export async function getDeployStatus({ owner, repo, runId, token }) {
    if (!owner || !repo || !runId) {
        throw new Error('`owner`, `repo`, and `runId` are all required.');
    }

    const resolvedToken = resolveToken(token);
    const run = await githubRequest(resolvedToken, 'GET', `/repos/${owner}/${repo}/actions/runs/${runId}`);

    return {
        id: run.id,
        status: run.status,
        conclusion: run.conclusion,
        headBranch: run.head_branch,
        htmlUrl: run.html_url,
        createdAt: run.created_at,
        updatedAt: run.updated_at,
    };
}

/**
 * Parses a `refs/tags/deploy/<host>[-pr<N>]` (or `deploy/<host>[-pr<N>]`) ref
 * name into its host alias and, if present, the PR number that scoped it.
 * Returns `null` if the ref doesn't match the `deploy/<host>...` shape.
 */
function parseDeployRef(refName, host) {
    const shortRef = refName.replace(/^refs\/tags\//, '');
    const prefix = `deploy/${host}`;

    if (shortRef === prefix) {
        return { ref: shortRef, prNumber: null };
    }

    const match = shortRef.match(new RegExp(`^${prefix.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}-pr(\\d+)$`));

    if (!match) {
        return null;
    }

    return { ref: shortRef, prNumber: Number(match[1]) };
}

/**
 * Resolves a git object (tag or commit) reference to the commit it ultimately
 * points at, following one level of tag annotation if needed.
 */
async function resolveCommit(token, owner, repo, sha, type) {
    if (type === 'tag') {
        const tag = await githubRequest(token, 'GET', `/repos/${owner}/${repo}/git/tags/${sha}`);
        sha = tag.object.sha;
    }

    return githubRequest(token, 'GET', `/repos/${owner}/${repo}/commits/${sha}`);
}

/**
 * Reads back the `refs/tags/deploy/<host>[-pr<N>]` markers that
 * `.github/workflows/deploy.yml` writes after every successful deploy, to
 * show what is actually deployed on each host right now — the deployed
 * commit, when it landed, and whether it still matches the current HEAD of
 * the host's configured branch (if any). Read-only.
 *
 * @param {object} params
 * @param {string} params.owner
 * @param {string} params.repo
 * @param {Array<{ host: string, branch?: string }>} params.hosts Hosts to check, e.g. from `deployConfig.loadDeployConfig().hosts`.
 * @param {string} [params.token]
 */
export async function listDeployments({ owner, repo, hosts, token }) {
    if (!owner || !repo) {
        throw new Error('`owner` and `repo` are both required.');
    }

    if (!Array.isArray(hosts) || hosts.length === 0) {
        throw new Error('`hosts` must be a non-empty array of { host, branch? } entries.');
    }

    const resolvedToken = resolveToken(token);
    const headShaCache = new Map();

    async function headShaFor(branch) {
        if (!branch) {
            return null;
        }

        if (!headShaCache.has(branch)) {
            headShaCache.set(
                branch,
                githubRequest(resolvedToken, 'GET', `/repos/${owner}/${repo}/commits/${encodeURIComponent(branch)}`)
                    .then((commit) => commit.sha)
                    .catch(() => null)
            );
        }

        return headShaCache.get(branch);
    }

    const deployments = [];

    for (const { host, branch } of hosts) {
        let matches;

        try {
            matches = await githubRequest(resolvedToken, 'GET', `/repos/${owner}/${repo}/git/matching-refs/tags/deploy/${encodeURIComponent(host)}`);
        } catch (error) {
            deployments.push({ host, branch: branch ?? null, deployed: null, error: error.message });
            continue;
        }

        if (!Array.isArray(matches) || matches.length === 0) {
            deployments.push({ host, branch: branch ?? null, deployed: null });
            continue;
        }

        for (const match of matches) {
            const parsed = parseDeployRef(match.ref, host);

            if (!parsed) {
                continue;
            }

            const commit = await resolveCommit(resolvedToken, owner, repo, match.object.sha, match.object.type);
            const headSha = await headShaFor(branch);

            deployments.push({
                host,
                ref: parsed.ref,
                prNumber: parsed.prNumber,
                sha: commit.sha,
                shortSha: commit.sha.slice(0, 7),
                commitMessage: commit.commit.message.split('\n')[0],
                deployedAt: commit.commit.author.date,
                branch: branch ?? null,
                headSha,
                upToDate: headSha ? headSha === commit.sha : null,
            });
        }
    }

    return deployments;
}
