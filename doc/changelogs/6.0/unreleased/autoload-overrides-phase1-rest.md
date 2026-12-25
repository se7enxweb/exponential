## 2026-12-25: The kernel override wizard also copies Composer classes and shows the override doctor's report

### Added

- Added: the kernel override wizard finds and copies Composer classes too (vendor_override/ in the new extension) and shows the override doctor's report
- Added: Setup, System information shows the number of class overrides and skipped copies
- Added: the Velocity warm-up watches the class override array, so the server logs "warm-up stale" when it is generated again without a restart
- Added: German user guide for class overrides from extensions

### Updated

- Updated: ./console exp:autoload:overrides loads the extension settings
