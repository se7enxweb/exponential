---
title: Securing Varnish in front of Exponential
audience: admin, hosting
summary: The security rules for Varnish with Exponential - purge and ban only from the purgers ACL and with a token kept in files, never expose the purge tags (xkey) or the cache debug headers to visitors, never cache personal answers, keep the backend unreachable around Varnish, block purge methods at the TLS terminator, and keep the VCL under configuration management.
keywords: security, purge ACL, acl purgers, acl debuggers, purge token, X-Purge-Token, purge.token, AuthHeaderValueFile, std.fileread, xkey header hidden, internal ids, X-Exp-Cache, BAN, X-Ban-Header allow list, firewall, backend port, TLS terminator, PURGE blocked, personal data, Cache-Control private, cache poisoning, Host header
type: guide
---
# Security

[Varnish guide](README.md) · Previous: [Troubleshooting](troubleshooting.md) · Next: [Several servers and clusters](several-servers-and-clusters.md)

## Contents

1. [Who may purge](#who-may-purge)
2. [What visitors must not see](#what-visitors-must-not-see)
3. [What must never be stored](#what-must-never-be-stored)
4. [The backend behind Varnish](#the-backend-behind-varnish)
5. [The TLS terminator](#the-tls-terminator)
6. [Operations](#operations)

## Who may purge

- **`acl purgers`** holds the web servers and cron hosts that run Exponential, nothing else. A purge from anywhere else
  is answered `403`. An open purge lets anyone empty the cache at will, which turns every visit into a full render:
  a denial of service with one request.
- **A token on top of the ACL.** Addresses can be shared (a NAT, a container network). Put a random value in
  `/etc/varnish/purge.token` (mode 0640, group `varnish`) and the same value in the file named by
  `[Driver_varnish] AuthHeaderValueFile` (mode 0600, owned by the user PHP runs as). The value is never in an INI file,
  never in the VCL, never in a log line: the VCL removes `X-Purge-Token` before anything else, and
  `exp_proxy_purge`'s log never contains it.
- **Bans are limited.** A purger may ban by tags only on `xkey`, `Surrogate-Key` or `Cache-Tag`, and the expression may
  not contain spaces or other operators that would widen it.

## What visitors must not see

- The `xkey` header names internal node, object, class and section ids. It is sent by the kernel only when
  `TagHeader` is set, and removed by the reference VCL for every client outside `acl debuggers`. The same holds for
  `Surrogate-Key`, `Cache-Tag`, `X-Exp-Cache`, `X-Varnish` and `Via`.
- Keep `acl debuggers` to loopback and your administrators' addresses. A CDN in front of Varnish connects from its own
  addresses; never add those to `debuggers`.
- `X-Cache` and `X-Cache-Hits` are only added for debuggers.

## What must never be stored

- Answers to visitors with a session or `is_logged_in` (passed in `vcl_recv`).
- Answers with `Set-Cookie`, `private`, `no-store`, `no-cache` (made uncacheable in `vcl_backend_response`).
- Module views that belong to one visitor (`user`, `shop`, `content/edit`, ...), and the administration host.

Each rule alone would leak pages if another were removed; keep all three. Changing one of them is a change for the
`varnishtest` files ([The VCL explained](the-vcl-explained.md#testing-changes)).

The cache key holds the `Host` header. Let the TLS terminator accept only your site's names (a `server_name` without a
catch-all, or a default server that answers `421`), so a request with a forged `Host` cannot fill the cache with pages
under names you do not serve.

## The backend behind Varnish

- The web server listens on loopback (`127.0.0.1:8080`) or a private network only. A firewall rule closes it from
  outside. Otherwise a visitor can bypass the cache and the security headers of the terminator.
- Varnish's purge listener (`127.0.0.1:6081` in the setup guide) is not reachable from outside either.
- Trust Varnish in `TrustedProxies[]` by its exact address, never a public range.

## The TLS terminator

Requests from the terminator reach Varnish from `127.0.0.1`, an address in `purgers`. **Block `PURGE` and `BAN` at the
terminator**, so a visitor's purge never arrives from a trusted address:

```nginx
if ($request_method !~ ^(GET|HEAD|POST|PUT|PATCH|DELETE|OPTIONS)$) { return 405; }
```

HAProxy: `http-request deny if { method PURGE BAN }`. With the token in place, a purge passed on would still be refused;
block it anyway.

## Operations

- Keep `/etc/varnish/default.vcl` in configuration management; compare it with `share/varnish/default.vcl` after every
  kernel update.
- Load changes with `varnishreload`; a VCL that does not compile is never activated.
- Restrict `varnishadm` (the secret file `/etc/varnish/secret`, root only).

## Related pages

- [The VCL explained](the-vcl-explained.md)
- [Signed-in users and the role-aware cache](signed-in-users-and-role-aware-cache.md)
- [Security and audit](../security-and-audit.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
