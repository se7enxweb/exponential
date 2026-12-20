## 2026-12-20: The shortcut ./console is shipped in the installation root

### Added

- Added: The file `console` in the installation root, an executable shortcut that runs `bin/php/console`, so `./console exp:...` works in every installation as the documentation writes it. The documentation (English and German) no longer tells you to create it with `ln -s`. An installation that made the shortcut by hand has an untracked file in its place: `xne upgrade` keeps it in the upgrade's backup and writes the shipped file; updating a Git checkout by hand, move the link aside first (chapter 11 of the installation guide).
