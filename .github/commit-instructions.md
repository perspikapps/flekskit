<!-- @format -->

# Commit Instructions

Use conventional commit message format with scope name being the name of the impacted workspace folder.

If multiple workspace folders are impacted, use empty scope name.

Keep conscise commit messages, ideally under 50 characters in total length.

Do not include emojis in commit messages as they will be added automatically during commit.

## Pull Request Titles

PR titles must follow the same conventional commit format and **must include an emoji** after the type and colon.

Examples:
- ✅ `feat: ✨ add new feature`
- ✅ `fix: 🐛 resolve validation issue`
- ✅ `docs: 📚️ update documentation`
- ❌ `feat: add new feature` (missing emoji)

The PR validation workflow will automatically check for emoji presence using devmoji based on the tomgrv/devcontainer-features rules.
