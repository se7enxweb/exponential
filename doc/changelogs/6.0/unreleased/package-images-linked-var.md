## 2026-12-30: Images of packages are imported when var is a link

### Fixed

- Fixed: When the `var` directory is a link to a place outside the installation, the installer could not import the images of its packages, for example the logo, and logged "The image file is not a file inside the installation, its var or temporary directory". The linked `var` directory now counts as part of the installation.
