## 2026-12-20: A class package leaves out the attributes of a datatype the installation does not have

### Fixed

- Fixed: Installing a content class package created every attribute of the class, also one whose datatype the
  installation does not have. On PHP 7.4, where Composer does not install exp_enhanced_link, the multisite site
  package's classes asked for 20 `ngenhancedlink` attributes, and each wrote "Datatype not found" and "Could not
  get instance of datatype" to the error log. The class package handler now leaves such an attribute out, with a
  warning that names the class, the attribute and the datatype; the package's objects skip its value as they skip
  the value of any attribute their class does not have. Merging a class package into an existing class reports
  the attribute as not added, as before, without the error log entries.

### Added

- Added: `eZDataType::isAvailable( $type )`, whether the installation has a datatype (registered, or its file in
  one of the datatype directories of content.ini), without writing to the log when it does not.
