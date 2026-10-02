---
applyTo: '.github/**'
---

<!-- @format -->

## PR Order Links

Every pull request body carries an `## Order` section so the merge sequence of related PRs can be read at a glance.

```md
## Order

Depends on: #228, #237
Blocks: #230
Merge order: 2/5
```

- `Depends on:` is mandatory — list PR or issue numbers that must be closed or merged first, or `none`.
- `Blocks:` and `Merge order:` are optional but expected for stacked sets.
- When a PR contains its parent's code, set its base branch to the parent's branch; otherwise the base stays `develop`.
- CI (`check-pr-order` in `validate-pr-format.yml`) fails a non-draft PR whose body lacks `Depends on:` or that lists a dependency still open. Draft PRs and bot PRs are exempt.
- When a dependency merges, remove it from the `Depends on:` line (or the check passes automatically once it is closed).
