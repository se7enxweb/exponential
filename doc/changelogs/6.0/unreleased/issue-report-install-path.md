## 2026-12-31: The issue report of the help takes out the installation path only where it is a whole path

### Fixed

- Fixed: The issue report of the help replaces the path of the installation only where it stands as a whole path. With an installation in a very short path, parts of other paths were replaced too, and the rest of such a path stayed in the report. A path that only begins with the installation path, such as a neighboring directory, is left out as a whole.
