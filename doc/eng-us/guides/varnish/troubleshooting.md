---
title: Troubleshooting Varnish in front of Exponential
audience: admin, hosting, developer
summary: A table of symptoms, causes and fixes for Varnish in front of Exponential - nothing cached, stale pages after a publish, signed-in pages shown to others, purges refused or ignored, xkey not loading, 503 errors, redirect loops, low hit rate, bans piling up - each with the command that confirms the cause.
keywords: troubleshooting, not cached, always MISS, stale page, purge not working, 403 Forbidden, 400 ban, xkey not found, vmod, 503 Backend fetch failed, first_byte_timeout, Sick backend, redirect loop, hit rate, hit-for-miss, Set-Cookie, no-cache, Vary, ban list, TagHeader, ContentChangePurges, exp_proxy_purge log
type: guide
---
# Troubleshooting

[Varnish guide](README.md) · Previous: [Testing](testing-with-curl-varnishlog-varnishstat.md) · Next: [Security](security.md)

| Symptom | Likely cause | Confirm | Fix |
|---|---|---|---|
| Every page is `MISS`, never `HIT` | the backend sends `no-cache` (HTTP cache off) | `curl -sI http://127.0.0.1:8080/ -H 'Host: ...'` shows `no-cache` | `httpcache.ini Enabled=enabled`, `CachedSiteAccesses[]` with the public siteaccess ([httpcache.ini](httpcache-ini-settings.md)) |
| `MISS` on the second request of a page; the backend shows `X-Exp-Cache: BYPASS (query string)` | a query parameter not in `QueryStringParameters[]` | `X-Exp-Cache` from the backend | add the parameter, or drop it in `vcl_recv` |
| Always `PASS` for anonymous visitors | a session cookie on every request (a module starts a session) | `varnishlog -q 'VCL_return eq "pass"' -i ReqHeader` | find what starts the session; the kernel starts none for plain views |
| Pages stay old after a publish | `exp_proxy_purge` not enabled, or its driver failing | `./console ext:exp_proxy_purge:status`, `var/log/exp_proxy_purge.log` | enable it; fix `Servers[]`; run the cron part |
| Purge answers `Purged 0 objects` | the pages carry no `xkey` header | `curl -sI` from a debugger address shows no `xkey:` | `httpcache.ini TagHeader=xkey`; purge everything once (`ez-all` reaches only tagged pages) |
| Purge answers `403 Forbidden` | sender not in `acl purgers`, or token mismatch | `varnishlog -q 'RespStatus == 403'` | add the web server to `purgers`; make `AuthHeaderValueFile` hold the same value as `/etc/varnish/purge.token`; `varnishreload` after changing the token |
| Ban answers `400` with a regex error | a hand-made ban with spaces, or a quote | the reason of the answer | send `[ ,]` as `exp_proxy_purge` does, or use tag purges |
| Old page comes back right after a purge | the kernel's HTTP cache still held it | `X-Exp-Cache: HIT` in the fresh fetch | purge the kernel too: `exp:cache httpcache purge`, then Varnish |
| A renamed page stays old under its old address | its old alias was not purged | `ext:exp_proxy_purge:purge --node=<id> --dry-run` lists the URLs | keep `HistoryUrlsPerNode` above 0; use tag purges |
| Signed-in page shown to another visitor | cookie rule changed, or a custom `vcl_backend_response` stored a `private` answer | `varnishlog -q 'ReqHeader:Cookie ~ "is_logged_in"' -i VCL_return` must show `pass` | restore the rules of the reference VCL; ban everything (`varnishadm 'ban req.url ~ .'`) |
| `varnishd -C` fails at `import xkey` | varnish-modules missing or built for another Varnish | `ls` the vmod directory | install varnish-modules for exactly this Varnish version |
| `503 Backend fetch failed` | backend down, wrong port, or `first_byte_timeout` too short for a cold page | `varnishadm backend.list`; `varnishlog -q 'RespStatus == 503' -i FetchError` | fix the backend address; raise the timeout |
| Backend `Sick` while the site works | probe's Host or address wrong, or `/` redirects | `varnishadm backend.list -p` | fix `.request`, or `.expected_response = 301` |
| Redirect loop on HTTPS | no `X-Forwarded-Proto` from the terminator, or Varnish not trusted | [TLS termination](tls-termination-and-forwarded-headers.md#checks) | set the header; `TrustedProxies[]` |
| Low hit rate | `ContentChangePurges=all` on a site that publishes often; tracking parameters; many variants | `varnishstat`, `varnishncsa` | `ContentChangePurges=tags` when templates allow; drop parameters in `vcl_recv` |
| `n_lru_nuked` grows | storage too small | `varnishstat -1 -f MAIN.n_lru_nuked` | raise `-s malloc,<size>` |
| Ban list keeps growing | bans that test `req.*` cannot be lurked | `varnishadm ban.list` | ban on `obj.*` only, as the reference VCL does; prefer `TagMode=xkey` |
| `xkey` visible to visitors | the visitor's address is in `debuggers`, or a custom `vcl_deliver` | `curl -sI` from outside | narrow the ACL ([Security](security.md)) |

## Related pages

- [Testing with curl, varnishlog and varnishstat](testing-with-curl-varnishlog-varnishstat.md)
- [Varnish and reverse proxies (hosting)](../../help/hosting/performance/varnish-and-reverse-proxies.md#checks-and-symptoms)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
