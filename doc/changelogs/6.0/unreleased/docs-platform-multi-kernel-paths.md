## 2026-12-22: The Multi-Kernel Bridge guide leads with the two paths: migrating an existing site and a new site installation

### Added

- Added: The Multi-Kernel Bridge guide's page "Migrating an existing site" (`doc/eng-us/guides/platform-multi-kernel/migrating-an-existing-site.md`, German `bestehende-site-migrieren.md`): the existing site unchanged behind Exponential Platform through its bridge and profile, its content imported in repeatable stages with 7x SQLI Import inside an Exponential 6.0.15 siteaccess (dry run, run, status, report, retry, undo as the rollback), and pure Exponential with the MKB removed; numbered steps, commands, checks and rollback at every stage, and which steps are manual.
- Added: The page "New site installation" (`new-site-installation.md`, German `neue-site-installieren.md`): a new Exponential Platform project with the MKB, a bridge and its profile from day one.

### Updated

- Updated: The guide's README in English and German starts with a "which path are you on?" chooser that links the two paths first, and every per-platform page has a "Migrating from" and a "New install" section.
