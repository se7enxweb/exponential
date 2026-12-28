## 2026-12-27: Every option name of the custom tags reaches the translators

### Fixed

- Fixed: `exp:customtag:strings` left out the options of a drop-down list that have no `AttributeOptionLabel[]`, which the
  editor shows as their value in words. It now collects the name of every option and color token, and a test fails when
  one is missing.
- Fixed: In German two layout tags were both named "Gruppe". `cluster`, whose items wrap onto the next line, is now
  "Reihe mit Umbruch"; `group_block` keeps "Gruppe".

### Added

- Added: German names for the 204 option names of the media tags that had none. The names of services are spelled the way
  the services spell them (AllTrails, SoundCloud, OpenStreetMap).
