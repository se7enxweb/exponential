## 2026-12-17: Well-known names an extension maps answer on sites with older web server rules

### Fixed

- Fixed: On a site whose web server rules predate the 6.0.15 `/.well-known/` rewrite, `index.php` passed only the kernel's own well-known names to the REST kernel. Names an extension maps in its `rest.ini [WellKnownSettings]` (`assetlinks.json` and `apple-app-site-association` of exp_app_connect) answered the site's 404 page. Every `/.well-known/<name>` now goes to the REST kernel, which routes the mapped names after the extensions are active and answers 404 for the others.
