## 2027-01-01: The sub-items list shows the thumbnails of images that are not made yet

### Fixed

- Fixed: The thumbnails of the administration's sub-items list (`ezjscnode::subtree`, `thumbnail_url`) use the signed
  `content/image` address while an image alias is not made yet (image.ini `[AliasSettings]` `AliasGeneration=on-demand`).
  They used the path of the file, which only shows on a web server that leads missing storage paths to
  `index_image.php`. An alias that is there keeps the path of its file, and so does `AliasGeneration=render`.
