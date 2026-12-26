## 2026-12-26: Setup > Custom tags

### Added

- Added: Setup > Custom tags (`customtag/catalog`, policy `customtag/manage`): every library tag by family with a
  search and a state filter, the state for one siteaccess or settings/override, and a button that switches a tag on
  or off. The site-wide choices `LibraryTagSet` and `LibraryRolePolicy` are made there too. See
  [Setup > Custom tags](../eng-us/features/6.0/custom-tag-admin.md).
- Added: the page of one tag (`customtag/tag/<tag>`): its definition and attributes, a live preview in the design of
  a siteaccess in light and dark mode that follows the attribute fields as they change, switching it for a class
  attribute (`ClassAttributeLibraryTags[]`), the roles that grant it with `customtag/use`, its presets and its uses.
- Added: every change is written to `content.ini` through the INI editor (line by line, with a backup) after
  "Verify it's you" (the group `system`); the message shows the lines written.
- Added: `./console exp:customtag:scan --usage` and the usage report `customtag/usage`: uses and objects per tag, tags
  `content.ini` does not define, aliases, and library tags used but switched off (`--json`, `--save`,
  `--fail-on-unknown`). Read only.
- Added: presets of library tags, one section `[CustomTagPreset_<id>]` of `content.ini` each (`Tag`, `Label`,
  `Description`, `AttributeValues[]`), checked against the tag's attributes and managed on `customtag/presets`;
  `expCustomTagPresets::forTag()` for the editors.
