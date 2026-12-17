## 2026-12-17: Velocity protocols and features, in English and German

### Added

- Added: The page "Velocity: protocols and features" (`doc/eng-us/bc/6.0/velocity-protocols.md`, German
  `doc/ger-de/bc/6.0/velocity-protokolle.md`): a support matrix of what Exponential Velocity speaks on its own
  listeners and what a front provides (HTTP/1.1, HTTP/2 over TLS through ALPN, HTTP/3 and QUIC through a CDN or a
  QUIC-capable nginx, HAProxy or Caddy, TLS 1.2/1.3, SNI, WebSockets, Server-Sent Events, gzip and brotli, Range,
  Early Hints, PROXY protocol, Unix sockets), how to offer HTTP/3, the recommended deployments and the checks.

### Updated

- Updated: The engine tables of "Velocity engines" and "Application servers" gain an HTTP/3 row and link the page.
