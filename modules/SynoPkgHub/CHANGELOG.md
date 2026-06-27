# Changelog

## [Unreleased]

- Rewrote the public catalog endpoint (`CatalogController`/`GetTeamCatalog`) with per-team catalog token scoping, a real `Download` model recording every redirect, and fixed `Architecture`/`Description`/`DisplayName` lookups that previously used nonexistent columns.
- Fixed `Utils\SPK` to correctly parse Synology `.spk` archives (plain or gzip-compressed tar via `PharData`) instead of the previous broken `ZipArchive`/JSON implementation.
- `ImportPackage` now downloads each release's `.spk` asset and extracts real metadata (maintainer, distributor, license, dependencies, install/upgrade wizard flags, checksum, extract size) plus localised descriptions, display names and icons, populating previously-dead `Version`/`Build`/`Description`/`DisplayName`/`Icon` columns.
- Replaced the non-functional `_afterInsert`/`_afterDelete` methods on `Build`/`Icon` with real Eloquent `deleted()` hooks that clean up the corresponding file on disk; removed the equivalent dead methods on `Version` (referenced a nonexistent `path` column).
- Removed dangling `Package::screenshots()` and `Version::serviceDependencies()` relations referencing nonexistent models.
- Deleted unused `Actions/DeclareRepository`, `Actions/HandleRelease` and `Http/Controllers/GithubAppController` (orphaned, never wired into any route, listener or job).

## [1.0.0] - 2023-10-01

- Initial release of the Synopkg module.
