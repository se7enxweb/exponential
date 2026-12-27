## 2026-12-26: The custom tag catalog shows real icons, and every preview shows the tag instead of a message

### Added

- Added: `AttributeExample[<attribute>]` in the section of a library tag: the value a preview shows until one is
  entered. The library's tags have one for each attribute whose type alone gives no useful sample
  (`doc/eng-us/reference/custom-tag-definition.md`).

### Fixed

- Fixed: The catalog of the online editor drew the name of each tag's icon as letters of the admin's icon font, over the
  tag's name. It now shows the icon, and a neutral one for a name the icon set does not have.
- Fixed: 436 library tags named an icon that does not exist. Every `Icon` in `settings/content.ini` is now a Bootstrap
  Icons name, the files are in `share/icons/bootstrap-icons/svg/`, and a test keeps it so.
- Fixed: The previews in the administration and in the online editor showed an error, "There is no data to show" or
  "This content cannot be shown" for 286 of the 1,003 library tags, because the sample values did not fit the tag. All
  of them now show the tag. Optional addresses stay empty, and no sample is read from another server.
