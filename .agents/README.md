<!-- @format -->

# `.agents/`

Single source of truth for every AI coding tool's configuration and guidance in this repo (Claude Code, GitHub Copilot, Gemini Code Assist). Every tool looks for its config at a fixed conventional path, so the real files live here and each conventional path is a symlink back into this directory. **Always edit the file under `.agents/`, never a symlink** — editing a symlink edits the same underlying file, but `git status` and diffs are clearer when you work from the canonical path.

## Layout

| Path here | Symlinked from | Consumed by |
| --- | --- | --- |
| `CLAUDE.md` | `/CLAUDE.md` | Claude Code (root instructions) |
| `modules-CLAUDE.md` | `/modules/CLAUDE.md` | Claude Code (directory-scoped, loaded when working under `modules/`) |
| `packages-CLAUDE.md` | `/packages/CLAUDE.md` | Claude Code (directory-scoped, loaded when working under `packages/`) |
| `skills/*` | `/.github/skills/*` and `/.claude/skills/*` | Copilot prompt files and Claude Code's Skill tool |
| `instructions/*.instructions.md` | `/.github/instructions/*.instructions.md` | Copilot's `applyTo`-glob directory-scoped rules |
| `prompts/*.md` | `/.github/prompts/*.md` | Copilot/VS Code prompt files |
| `gemini/config.yaml`, `gemini/styleguide.md` | `/.gemini/config.yaml`, `/.gemini/styleguide.md` | Gemini Code Assist automated PR review |

`AGENTS.md` at the repo root is **not** symlinked here — Laravel Boost regenerates it in place via `composer post-update-cmd-dev` → `artisan boost:update`, so it must stay a real file at the root or the next regeneration will silently replace the symlink with a plain file.

`boost.json` and `.vscode/mcp.json` are tool wiring (which skills to load, which MCP server to launch), not authored guidance content, so they stay where they are.

## Adding something new

1. Write the real file under the matching subdirectory here.
2. Symlink it from the conventional path the consuming tool expects, using a relative path (`ln -s ../../.agents/... .github/...`).
3. `git add` both — git tracks the symlink itself (mode `120000`), not a copy of the content.
