## 2026-12-13: pull requests write their changelog section into a file of their own

### Added

- Added: Changelog fragments. A pull request adds its section as `doc/changelogs/6.0/unreleased/<branch-name>.md`
  instead of appending it to the release's changelog: every pull request appended to the same last line of
  `doc/changelogs/6.0/6.0.15.md`, so each merge left all the others in conflict and each needed another merge from
  `main` (a `.gitattributes` `merge=union` would not help: GitHub's pull request merge ignores merge drivers). The
  Manifest workflow folds the fragments on `main` after the merge, before the translation waves and the manifest
  (`CHANGELOG=1` in `bin/shell/refreshmanifest.sh`): `./console exp:changelog fold` appends each to the changelog of
  the highest version in the series directory, in the order `main` received them, one blank line apart, removes them
  and commits the result on its own. `./console exp:changelog list` shows the fragments waiting. The help viewer
  leaves the directory out (`exphelp.ini [IndexSettings] ExcludePatterns[]`), Quality adds a notice to a pull request
  that edits the changelog directly, and CONTRIBUTING.md and the pull request template say how. Files:
  `kernel/classes/changelog/expchangelogfragments.php`, `kernel/private/classes/commands/changelog.php`,
  `bin/php/changelog.php`, `bin/shell/refreshmanifest.sh`, `.github/workflows/manifest.yml`,
  `.github/workflows/quality.yml`, `settings/exphelp.ini`. Tested in `expChangelogFragmentsTest`. Documented in
  [the quality checks](../../../eng-us/features/6.0/quality-checks.md#changelog-fragments).
