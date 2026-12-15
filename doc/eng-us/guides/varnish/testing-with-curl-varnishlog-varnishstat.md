---
title: Testing Varnish for Exponential with curl, varnishlog and varnishstat
audience: admin, hosting, developer
summary: Prove from the shell that Varnish caches anonymous pages, passes signed-in visitors, receives and applies purges, and keeps its hit rate - curl checks, varnishlog queries for misses, passes and purges, varnishstat counters, varnishncsa lines, the ban list, and the shipped varnishtest files.
keywords: testing, curl, curl -I, varnishlog, varnishlog -q, varnishlog -g request, varnishstat, MAIN.cache_hit, MAIN.cache_miss, MAIN.cache_hitpass, MAIN.cache_hitmiss, MAIN.n_object, varnishncsa, Varnish:hitmiss, varnishadm, ban.list, backend.list, varnishtest, vtc, X-Cache, Age, X-Exp-Cache, xkey
type: guide
---
# Testing with curl, varnishlog and varnishstat

[Varnish guide](README.md) · Previous: [TLS termination](tls-termination-and-forwarded-headers.md) · Next: [Troubleshooting](troubleshooting.md)

Run the curl checks from an address in the reference VCL's `debuggers` ACL, or you will not see `X-Cache` and `xkey`.

## Contents

1. [curl](#curl)
2. [varnishlog](#varnishlog)
3. [varnishstat](#varnishstat)
4. [varnishncsa](#varnishncsa)
5. [varnishadm](#varnishadm)
6. [varnishtest](#varnishtest)

## curl

```bash
H='Host: www.example.com'; V=http://127.0.0.1

# 1. anonymous: MISS, then HIT with a growing Age
curl -sI -H "$H" $V/news | grep -i -E '^(x-cache|age|cache-control|xkey|x-exp-cache):'
curl -sI -H "$H" $V/news | grep -i -E '^(x-cache|age):'

# 2. an analytics cookie changes nothing
curl -sI -H "$H" -H 'Cookie: _ga=GA1.1.1' $V/news | grep -i '^x-cache:'      # HIT

# 3. signed in: never a HIT, always private
curl -sI -H "$H" -H 'Cookie: is_logged_in=true' $V/news | grep -i -E '^(x-cache|cache-control):'

# 4. tag purge, then MISS
curl -s -X PURGE -H "X-Purge-Token: $(cat /etc/exponential/varnish-purge.token)" -H 'xkey-purge: l62' $V:6081/
curl -sI -H "$H" $V/news | grep -i '^x-cache:'                                 # MISS

# 5. a purge from elsewhere is refused
curl -s -X PURGE -H 'xkey-purge: ez-all' http://<public address>/               # Forbidden

# 6. a visitor never sees the tags
curl -sI https://www.example.com/news | grep -i -c '^xkey:'                     # 0 from outside
```

| Check | Expected |
|---|---|
| 1 | `X-Cache: MISS`, then `HIT`; `Cache-Control: public, max-age=300`; `xkey: ez-all ...` |
| 2 | `HIT` |
| 3 | `PASS` or `MISS`, `Cache-Control: private, no-store` |
| 4 | `Purged <n> objects`, then `MISS` |
| 5 | `Forbidden` (403) |
| 6 | `0` |

## varnishlog

```bash
# every purge and ban, with its answer
varnishlog -g request -q 'ReqMethod ~ "PURGE|BAN"' -i ReqMethod,ReqURL,ReqHeader,RespStatus,RespReason

# why a page is not cached: the backend's caching headers
varnishlog -g request -q 'ReqURL eq "/news"' -i ReqURL,VCL_call,VCL_return,BerespHeader,TTL

# every pass caused by a cookie
varnishlog -g request -q 'VCL_return eq "pass" and ReqHeader:Cookie' -i ReqURL,ReqHeader

# slow backend fetches
varnishlog -g request -q 'Timestamp:Beresp[3] > 1.0' -i ReqURL,Timestamp
```

`TTL RFC 300 ...` shows the lifetime Varnish took from `Cache-Control`; `TTL VCL ... uncacheable` the hit-for-miss of
an answer that may not be stored.

## varnishstat

```bash
varnishstat -1 -f MAIN.cache_hit -f MAIN.cache_miss -f MAIN.cache_hitpass -f MAIN.cache_hitmiss \
  -f MAIN.n_object -f MAIN.backend_fail -f MAIN.n_expired -f MAIN.n_lru_nuked
```

- Hit rate: `cache_hit / (cache_hit + cache_miss)`. Passed requests (signed in, POST) are counted elsewhere and do not
  lower it.
- `n_lru_nuked` growing: the storage (`-s malloc,...`) is too small.
- `backend_fail` growing: the backend refuses connections or times out.

## varnishncsa

An access log with the cache outcome per line:

```bash
varnishncsa -F '%h %m %U%q %s %{Varnish:hitmiss}x %{Varnish:handling}x %D'
```

## varnishadm

```bash
varnishadm backend.list         # Healthy or Sick, and the probe history
varnishadm ban.list             # bans waiting; should stay short
varnishadm vcl.list             # the loaded VCLs, the active one
```

## varnishtest

The repository ships two test files for the reference VCL:

```bash
sed '/\.probe = {/,/^    }/d' share/varnish/default.vcl > var/tmp/test.vcl
varnishtest -Dvcl=$PWD/var/tmp/test.vcl share/varnish/tests/anonymous-signed-in-and-purges.vtc
```

`purge-token.vtc` also needs `/etc/varnish/purge.token` holding `s3cret`; run it in a container rather than on a
server whose real token file is in place:

```bash
printf 's3cret\n' > var/tmp/purge.token
podman run --rm -v $PWD/share/varnish:/v:ro -v $PWD/var/tmp:/t:ro \
  -v $PWD/var/tmp/purge.token:/etc/varnish/purge.token:ro docker.io/library/varnish:7.7 \
  varnishtest -Dvcl=/t/test.vcl /v/tests/anonymous-signed-in-and-purges.vtc /v/tests/purge-token.vtc
```

Both pass on Varnish 7.7.3.

## Related pages

- [Troubleshooting](troubleshooting.md)
- [The VCL explained](the-vcl-explained.md#testing-changes)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
