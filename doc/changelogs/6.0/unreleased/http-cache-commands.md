## 2027-01-02: The documentation names the right command to empty the HTTP cache

### Fixed

- The pages about Exponential Platform DXP, in English and German, name `cache:clear` for the HTTP cache built into
  Exponential Platform, and `fos:httpcache:invalidate:tag ez-all` only behind Varnish. They no longer name the option
  `--all`, which does not exist.
- The same pages say where the built-in HTTP cache runs: the `public/index.php` of the DXP skeletons and starters hands
  every request directly to the kernel and does not read `APP_HTTP_CACHE`.
