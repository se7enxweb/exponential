## 2026-12-25: Active extensions can override kernel, Composer and other extensions' classes, found by the autoload scan alone

### Added

- Added: overrides of vendor classes from active extensions, found by the autoload scan
- Added: a class in one active extension can override another extension's class
- Added: the autoload generator warns when a file an override replaces has changed
- Added: ./console exp:autoload:overrides with list, check and explain, and the override check in exp:velocity deploy

### Updated

- Updated: the kernel override scan reads active extensions only
- Updated: when two extensions override one class, the first in the active extension order wins and the generator reports the skipped copies
