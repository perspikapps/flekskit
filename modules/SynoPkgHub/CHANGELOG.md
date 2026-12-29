<!-- @format -->

# Changelog

## [Unreleased]

- Added browser tests with desktop and phone screenshots for every screen of the module (`tests/Browser/ScreensTest.php`).
- Fixed the settings page, which showed no pre-release switch, and the empty "Imports" count in the repository list.
- Fixed the landing page: its buttons looked like plain text, and on a phone the footer stayed over the content.
- Fixed shared packages: a team that was only granted access to a repository could delete the owning team's packages and switch its builds off. Both now need the owning team.
- Rewrote the public catalog endpoint (`CatalogController`/`GetTeamCatalog`) with per-team catalog token scoping, a real `Download` model recording every redirect, and fixed `Architecture`/`Description`/`DisplayName` lookups that previously used nonexistent columns.
- Fixed `Utils\SPK` to correctly parse Synology `.spk` archives (plain or gzip-compressed tar via `PharData`) instead of the previous broken `ZipArchive`/JSON implementation.
- `ImportPackage` now downloads each release's `.spk` asset and extracts real metadata (maintainer, distributor, license, dependencies, install/upgrade wizard flags, checksum, extract size) plus localised descriptions, display names and icons, populating previously-dead `Version`/`Build`/`Description`/`DisplayName`/`Icon` columns.
- Replaced the non-functional `_afterInsert`/`_afterDelete` methods on `Build`/`Icon` with real Eloquent `deleted()` hooks that clean up the corresponding file on disk; removed the equivalent dead methods on `Version` (referenced a nonexistent `path` column).
- Removed dangling `Package::screenshots()` and `Version::serviceDependencies()` relations referencing nonexistent models.
- Deleted unused `Actions/DeclareRepository`, `Actions/HandleRelease` and `Http/Controllers/GithubAppController` (orphaned, never wired into any route, listener or job).
- Replaced the single plaintext `catalog_token` column on `SynoPkgTeamSettings` with a dedicated `CatalogToken` model: multiple SHA-256-hashed, named tokens per team, each independently revocable (soft-delete) without rotating every NAS's feed URL at once. The catalog endpoint and download redirect now resolve and scope by `CatalogToken` instead of `SynoPkgTeamSettings`.
- Added a `CatalogTokenResource` (Filament) for generating tokens (plaintext shown exactly once, never stored or shown again), listing them with last-used/created timestamps, and revoking them individually or in bulk; team owners see every token, members see only the ones they generated.
- Added a `BuildsRelationManager` to `PackageResource` showing every build across a package's versions with architecture(s), firmware, maintainer/license metadata, and a "Published" indicator (`active && !missing`); owners can toggle a build's `active` flag off directly to pull it from the catalog without re-importing.
- Added a `CatalogAnalytics` page with per-team download stats (all-time/30-day totals, most-downloaded package, top architecture) and a filterable `Download` history table (by package and date range).

## [1.0.0] - 2023-10-01

- Initial release of the Synopkg module.
