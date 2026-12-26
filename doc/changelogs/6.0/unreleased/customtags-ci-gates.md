## 2026-12-26: the custom tag library gets its own CI gates

### Added

- Added: the workflow `.github/workflows/customtags.yml` for the custom tag library. A pull request tests only the
  families its change touches (`.github/scripts/customtag_select.py` maps each changed file to families; a change to a
  shared part tests every family), a push to `main` and the nightly run test the whole library. Its jobs: the
  generated tests of every library tag, sharded (`CUSTOMTAG_SHARD=<n>/<N>`, `CUSTOMTAG_FAMILY=<family>,...`); a
  WCAG 2.2 AA check with axe-core of a gallery page per family in light and dark mode, kept as an artifact; a check that
  every label and help text is translated in every admin locale (`CUSTOMTAG_TRANSLATIONS_REQUIRED`, `ger-DE` by
  default, `all` once the translation pipeline covers every admin language); and a 45,000-tag performance smoke test
  of the compiler, the cache and a page view. See
  [The custom tag library in CI](../eng-us/features/6.0/custom-tag-library-ci.md).
- Added: German translations of the labels and help texts of the three sample tags `collapsible_section`, `callout`
  and `video_player`.

### Updated

- Updated: `expCustomTagLibraryRenderTest` takes `CUSTOMTAG_FAMILY` and is in the group `customtag-library`, which
  `phpunit.xml` leaves out of the usual run together with the new groups `customtag-gallery` and `customtag-scale`;
  the custom tag workflow runs them.
