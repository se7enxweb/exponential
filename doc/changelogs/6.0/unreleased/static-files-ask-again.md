## 2026-12-29: Velocity lets browsers and caches ask again for robots.txt, llms.txt and the sitemaps

### Fixed

- Fixed: With `StaticMaxAge` set (a year by default), Velocity sent the same lifetime for `robots.txt`, `llms.txt` and `sitemap*.xml`. They change under the same address, so a cache in front of the server kept answering with an old sitemap. They now carry `no-cache, must-revalidate`, as the service worker does; an unchanged file costs one `304`. Stylesheets, scripts and images keep their lifetime. Takes effect with the next restart of Velocity.
