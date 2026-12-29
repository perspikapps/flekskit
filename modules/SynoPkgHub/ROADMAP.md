<!-- @format -->

# SynoPkgHub roadmap

Status: intent confirmed by Thomas on 2026-12-29 ("Private first, public later"). Step 1 is built.

## Intent

**Purpose.** A team publishes Synology packages (`.spk` files) as GitHub releases. SynoPkgHub turns those releases into a private package source that the team's NAS devices read in DSM Package Center. A public directory comes later, as the last step.

**Users**

- Team owner: connects GitHub repositories, manages tokens, shares repositories with other teams.
- Team member: sees packages, creates their own tokens.
- NAS (DSM Package Center): reads the catalog with a token. It has no account.
- Administrator: sets up the GitHub App and can grant a team access to a repository.

**In scope:** declaring repositories, importing releases, serving the catalog and downloads per team, sharing between teams, download statistics.

**Out of scope:** building or signing packages, hosting files outside GitHub, a general REST API.

| Statement                                        | Basis                                                      |
| ------------------------------------------------ | ---------------------------------------------------------- |
| Catalogs belong to a team and need a token       | Fact: `CatalogController`, `CatalogToken`                  |
| Releases arrive by webhook or by manual sync     | Fact: `HandleGithubReleaseEvent`, `SyncRepositoryReleases` |
| Private catalogs first, a public directory later | Decided by Thomas, 2026-12-29                              |
| Private GitHub repositories must work            | Assumption: the code only handles public ones              |
| No REST API                                      | Assumption: the landing page promises one, none exists     |

## State

Checked on `develop` at 83ad91c. The module's 123 tests pass on SQLite and PHP 8.3. No check was made on a real NAS, on MySQL or against live GitHub. Each fault marked "reproduced" was seen in a temporary test, run on `develop` and on the code of [#219](https://github.com/perspikapps/flekskit/pull/219).

**Works:** repository declaration, webhook and manual import of public releases, hashed and revocable tokens, sharing between teams, download statistics, rate limits.

| #   | Fault                                                                                                                                      | Evidence   | Fixed by #219       |
| --- | ------------------------------------------------------------------------------------------------------------------------------------------ | ---------- | ------------------- |
| 1   | A team that was only granted read access can delete the owner's packages and switch its builds off                                         | Reproduced | No, fixed in step 1 |
| 2   | Packages marked `noarch` are never offered to a NAS                                                                                        | Reproduced | Yes                 |
| 3   | Packages marked `x86_64` are never offered to an Intel NAS such as `apollolake`                                                            | Reproduced | No                  |
| 4   | 1.9.0 is served although 1.10.0 exists                                                                                                     | Reproduced | No                  |
| 5   | Pre-releases are served as stable, and a NAS on the beta channel gets an empty catalog                                                     | Reproduced | No                  |
| 6   | The package's minimum DSM version (`os_min_ver`) is ignored, so an older NAS is offered a package it cannot run                            | Reproduced | No                  |
| 7   | A release holding two different packages shows only one                                                                                    | Reproduced | No                  |
| 8   | The settings page shows no pre-release switch, only the save button                                                                        | Reproduced | No                  |
| 9   | GitHub is called without credentials: private repositories fail, and public ones share a 60 calls an hour limit                            | Reproduced | No                  |
| 10  | A private file would not download either: the NAS is redirected to a GitHub address that needs a login                                     | Read       | No                  |
| 11  | Failed imports are not retried, and only the 30 latest releases are read                                                                   | Read       | No                  |
| 12  | Every import keeps a copy of the file that nothing serves. Every catalog request adds a log row that is never removed                      | Read       | No                  |
| 13  | Icons are extracted and stored but never sent to the NAS                                                                                   | Read       | No                  |
| 14  | The licence column holds 255 characters, so a real licence text is expected to fail on MySQL                                               | Read       | No                  |
| 15  | The landing page has 5 links to missing pages and 5 empty social links, and promises a REST API                                            | Reproduced | No                  |
| 16  | The README names the wrong environment variables, 5 linked guides do not exist, and `synopkghub:install --enabled-domain` is not an option | Read       | No                  |
| 17  | The module's GitHub App settings do not list the `release` event that automatic import needs                                               | Read       | No                  |
| 18  | When two teams have the same GitHub App enabled, the repository picker lists the private repository names connected by the other team      | Read       | No                  |
| 19  | `synopkghub:install` fails: it calls `github-app:setup`, which does not exist. The right name is `github-app:setup-config`                 | Reproduced | No                  |

**Placeholders:** `index.blade.php` ("Hello World"), the empty API route group, and `Models\User`, which only a core test uses.

**Open pull requests**

- [#219](https://github.com/perspikapps/flekskit/pull/219), import rebuild: sound base for the steps below. Its module tests passed. It conflicts with `develop` in `composer.json` and `composer.lock` only, and the module needs neither change.
- [#204](https://github.com/perspikapps/flekskit/pull/204), landing page brand mark and colours: small and independent. Not checked in a browser yet.

## Roadmap

Each step is one pull request with a test per changed Action. A step starts when the one before it is merged, unless it says otherwise.

| Step | Content                                                                                                                                                                                  | Faults          | Done when                                                                                                                  | Depends on                                                                                                                                                                                                                                                                           |
| ---- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------- | -------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| 1    | **Protect shared packages.** Only the owning team can delete packages or switch builds. Built in #276                                                                                    | 1               | A test with two teams shows both attempts refused                                                                          | None                                                                                                                                                                                                                                                                                 |
| 1b   | **Separate GitHub connections.** The repository picker uses `GithubTarget::visibleForTenant()`                                                                                           | 18              | A test with two teams shows neither sees the other's repositories                                                          | Approved by Thomas on 2026-12-29: an account connected as personal stays personal, one connected as a team's is available to the team members. Waits for laravel-github-app (#278), which owns and settles that rule. Released together with the same change to its connections page |
| 2    | **Land the import rebuild.** Drop the manifest changes from #219 and merge it                                                                                                            | 2               | #219 is merged and its CI is green                                                                                         | Thomas merges                                                                                                                                                                                                                                                                        |
| 3    | **Serve the right package.** Version order, beta channel, processor families, minimum DSM version, several packages per release, working pre-release switch                              | 3 to 8, 14      | Tests cover each case, and the import also passes on MySQL                                                                 | Step 2                                                                                                                                                                                                                                                                               |
| 4    | **Support private repositories.** Use the GitHub App's token for imports, hand the NAS a short-lived GitHub download link, retry failures, read all releases, repair the install command | 9 to 11, 17, 19 | A private repository's release installs on a real NAS                                                                      | laravel-github-app step 2 (#278): `CreateInstallationToken`. Platform: a queue that runs                                                                                                                                                                                             |
| 5    | **Limit storage.** Stop keeping package copies, delete catalog request logs after 90 days, delete existing copies                                                                        | 12              | An import leaves no `.spk` on disk, and a scheduled command removes old logs                                               | Step 4. Platform: the scheduler runs on hosts                                                                                                                                                                                                                                        |
| 6    | **Honest, uniform pages.** Merge #204, remove dead links and the REST API claim, send icons to the NAS, remove placeholders                                                              | 13, 15          | Every link on the landing page answers, no sideways scrolling at 375 px, touch targets are at least 44 px, NAS shows icons | #271 merged. Can run beside steps 3 to 5                                                                                                                                                                                                                                             |
| 7    | **Usable documentation.** Correct the README, one setup guide, one NAS guide                                                                                                             | 16              | A new user goes from an empty install to a package on a NAS with the guide alone                                           | Steps 4 and 6                                                                                                                                                                                                                                                                        |
| 8    | **Public directory.** Teams can publish a package for everyone. Details are agreed with Thomas before it is built: who may publish, moderation, access without a token                   | None            | Agreed when the step is planned                                                                                            | Steps 1 to 7                                                                                                                                                                                                                                                                         |

**Complete** for private catalogs means steps 1 to 7 are done and one release has gone from a private GitHub repository to an install on a real NAS.

**Roll back:** steps 1, 1b, 3, 4, 6 and 7 by reverting the pull request. Step 2 adds two migrations, whose data conversion must be tried on a database copy first. Step 5 deletes files, which can be imported again from GitHub.

## Open questions

For Thomas. The recommended answer is used unless he says otherwise.

1. **Pull requests:** keep #219 and #204 as the base for steps 2 and 6? Recommended: yes.
2. **Logs:** delete catalog request logs after 90 days? Download history, which holds IP addresses, has no limit either. Recommended: 90 days for logs, and remove IP addresses after the same time.
3. **DSM versions:** which must be supported? Recommended: DSM 7 only.
4. **Test NAS:** which device and repository can be used for the final check in step 4?

For the platform thread:

- Should terms, privacy and status pages exist for all modules? Until then step 6 removes the links.
- Module tables start with `synopkg_`, while the repository rule asks for `synopkghub_`. Recommended: record an exception, because renaming 18 tables brings users nothing.
