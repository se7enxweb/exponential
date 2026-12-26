## 2026-12-26: the custom tag library is exported for Exponential Platform

### Added

- Added: `./console exp:customtag:export` writes the manifest of the custom tag library (JSON, byte-stable, translated
  labels with `--labels`, `--check` compares) and `share/customtags/manifest.json` carries the manifest of the kernel's
  own tags; `./console exp:customtag:parity` compares the library with the Exponential Platform custom tag library
  (`se7enxweb/exponential-platform-custom-tags-bundle`). Guide: [Custom tags on Exponential Platform](../eng-us/guides/custom-tags-platform-library.md),
  in English and German.
