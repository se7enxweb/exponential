---
title: Testing LiteSpeed Cache with curl
audience: admin, hosting, developer
summary: Prove LSCache in front of Exponential from the shell - miss then hit (X-LiteSpeed-Cache, a render that stays the same; OpenLiteSpeed sends no Age header), signed-in requests never served the anonymous copy, private copies kept apart, tags present on a miss before the headers are unset, purges by hand and by publishing, an external PURGE refused, the cross-user check, and the hit rate.
keywords: testing, curl, X-LiteSpeed-Cache, hit, miss, Age header, render, signed in, private, _lscache_vary, is_logged_in, tags, purge by hand, publish, PURGE 405, lspurge 403, cross-user check, hit rate, load test
type: guide
---
# Testing

[LiteSpeed guide](README.md) · Previous: [Emergencies](emergencies.md)

Replace `www.example.com` with your site.

## A miss, then a hit

```bash
curl -s -D - -o /dev/null https://www.example.com/ | grep -i x-litespeed-cache    # x-litespeed-cache: miss
curl -s -D - -o /dev/null https://www.example.com/ | grep -i x-litespeed-cache    # x-litespeed-cache: hit
```

OpenLiteSpeed 1.9.6 sends **no `Age` header** on a hit (tested), so a rising `Age` cannot be the proof there. Compare
the bodies instead: a hit is byte for byte the same render (`curl -s URL | sha1sum` twice), and with the debug output
off the page's generation time does not change.

## Signed-in and private

```bash
# a signed-in visitor (copy the cookies from your browser): never "hit" on the anonymous copy
curl -s -D - -o /dev/null -H 'Cookie: is_logged_in=true; eZSESSID...=<id>; _lscache_vary=signed-in' https://www.example.com/
```

The first answer is a miss (the private copy is made), the next within two minutes a `hit,private`. Another session's
cookies never get it; a request without cookies never gets it.

## Tags

The tags are visible only on a miss, and only while the `extraHeaders` unset is not yet in place:
`curl -sI https://www.example.com/ | grep -i x-litespeed-tag`. Once it is, nothing `X-LiteSpeed-*` but
`X-LiteSpeed-Cache` may appear. To see the tags of a page afterwards, use
`./console ext:exp_proxy_purge:purge --node=<id> --dry-run`.

## Purges

1. Ask a page until it is a `hit`.
2. `./console ext:exp_proxy_purge:purge --tag=l<node id> --driver=litespeed` (prints `OK ... -> 200`).
3. Ask it again: `miss`.
4. Publish the page in the admin, ask it again: `miss` and the new text.

## Purges from outside fail

```bash
curl -s -o /dev/null -w '%{http_code}\n' -X PURGE https://www.example.com/            # 405 from any untrusted address
curl -s -o /dev/null -w '%{http_code}\n' -X POST -H 'X-Exp-Purge-Token: wrong' \
     --data '{"purge":["*"]}' https://www.example.com/exp_proxy_purge/lspurge          # 403
```

## The cross-user check and the hit rate

`./console ext:exp_proxy_purge:litespeed --check --dry-run` must print `PASS`. For the hit rate, replay your access log
against the site (or use a load tool) with and without LSCache and compare the share of `x-litespeed-cache: hit`
answers and the PHP load with your Varnish or kernel-cache figures.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
