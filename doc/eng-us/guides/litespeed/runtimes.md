---
title: LiteSpeed Cache with LSAPI, PHP-FPM and Velocity
audience: admin, hosting
summary: Which setting each PHP runtime needs behind LiteSpeed - LSAPI is detected (Enabled=auto), PHP-FPM or Exponential Velocity behind LiteSpeed as a proxy need Enabled=enabled - and why the headers are the same under each; the kernel's own HTTP cache and its answers.
keywords: LSAPI, lsphp, PHP_SAPI litespeed, SERVER_SOFTWARE LiteSpeed, PHP-FPM, proxy, extprocessor proxy, Velocity, Enabled=auto, Enabled=enabled, early exit, kernel HTTP cache, HIT, X-LSCACHE
type: guide
---
# Runtimes

[LiteSpeed guide](README.md) · Previous: [Security](security.md) · Next: [Emergencies](emergencies.md)

| Runtime | How PHP sees LiteSpeed | `[LiteSpeedSettings] Enabled` |
|---|---|---|
| LSAPI (lsphp) | `PHP_SAPI` is `litespeed`, `SERVER_SOFTWARE` is `LiteSpeed` | `auto` (detected) |
| PHP-FPM behind LiteSpeed as a proxy | nothing: LiteSpeed sends `X-Forwarded-For`, `-Proto` and `-Host`, no LiteSpeed marker (tested) | `enabled` |
| Exponential Velocity behind LiteSpeed as a proxy | nothing, as above | `enabled` |

The kernel sends identical headers under each: the decision does not depend on the runtime. On OpenLiteSpeed 1.9.6,
`X-LiteSpeed-Cache-Control`, `X-LiteSpeed-Tag`, `X-LiteSpeed-Purge` and the private cache worked the same for a
proxied backend as for lsphp (tested). Add the `extraHeaders` unset of the server configuration to the proxy context
too.

`Enabled=enabled` on a server that is not behind LiteSpeed sends the headers to visitors: use it only where LiteSpeed
is in front.

## The kernel's own HTTP cache

It may be on or off. On (recommended), its answers given before the kernel runs (the early exit, Velocity's parent)
carry the same LSCache headers as a rendered page: public with the page's tags for a visitor without a session, never
longer than the page has left; `no-cache` for a personal answer and while the kill switch is on. So a page LSCache no
longer holds is answered from the kernel's cache and kept by LSCache again.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
