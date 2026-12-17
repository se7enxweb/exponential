## 2026-12-17: A guide to running Exponential with Cloudflare, in English and German

### Added

- Added: The guide "Cloudflare with Exponential" (`doc/eng-us/guides/cloudflare/`, German
  `doc/ger-de/anleitungen/cloudflare/`): DNS, proxying and SSL/TLS (Full (strict), origin certificates, Authenticated
  Origin Pulls, the visitor's address through `TrustedProxies[]` or the web server's real-IP module, HSTS), caching
  anonymous pages at the edge without Varnish (a Cache Rule that bypasses the session and `is_logged_in` cookies, the
  kernel's `Cache-Control`, `ETag` and stale directives, Tiered Cache, Cache Reserve, static files and image aliases),
  purging on publish with the Cloudflare driver of `exp_proxy_purge`, security (WAF and rate limiting rules for sign-in,
  search and language switching, bots, Turnstile next to the shipped captcha datatypes, Access, Tunnel, mTLS), R2 as the
  bucket of the S3 DFS backend with Images and Stream, headless front ends on Workers and Pages, Load Balancing on the
  content API's health routes, and operations with a go-live checklist.

### Updated

- Updated: The guides indexes and the page "Cloudflare in front of Varnish" link the new guide.
