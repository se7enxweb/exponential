# The render cap: how long a visitor ever waits
> Exponential React · developer and operations guide · [All pages](README.md)

A React page must never be slower for a visitor than its PHP twin by more than a known, small amount. This page lists
every time limit between the visitor and a rendered page, from the service's own render cap to the front's timeout,
and what happens when one is reached.

## The limits, from the inside out

| Limit | Default | Where | When it is reached |
|---|---|---|---|
| `EXP_SSR_API_TIMEOUT_MS` | 4000 ms | every GraphQL request (`createClient({ timeoutMs })`, one attempt) | the render fails; the page goes to PHP (`error`, 503) |
| `EXP_SSR_HEAD_TIMEOUT_MS` | 3000 ms | reading media's page head (`themeAssets()`) | the last good head is used; without one the page goes to PHP (`media head unavailable: ...`) |
| `EXP_SSR_RENDER_WAIT_MS` | 3500 ms | a request for a page without a cached copy (`cached()`) | PHP answers this visitor (`render takes longer than 3500 ms`); the render goes on and is kept for the next one |
| front timeout | 5 s | vcc `node_timeout`, Velocity `timeout`, nginx `proxy_read_timeout 5s` | the front serves PHP |
| front connect | 2 s (vcc, Velocity), 1 s (nginx snippet) | connecting to the service | the front serves PHP |

The render cap is `EXP_SSR_RENDER_WAIT_MS`. Older extension guides describe it as "read, but without effect"; the
current `server.ts` uses it as shown below.

## How the cap works

```ts
// no copy yet: wait for the render at most WAIT_MS, then PHP answers this visitor while the render goes on and is
// kept for the next one (no visitor waits for a slow API)
const p = render(alias);
const late = new Promise<Entry>((resolve) => {
  timer = setTimeout(() => resolve({ at: Date.now(), pass: `render takes longer than ${WAIT_MS} ms` }), WAIT_MS);
});
return { ...(await Promise.race([p, late])), state: 'MISS' };
```

Only a `MISS` waits. A `HIT` or `STALE` copy is sent at once, whatever the age; the refresh runs in the background.
So in normal operation (warm cache) the cap is never reached, and after a restart the copies restored from
`EXP_SSR_CACHE_DIR` answer at once.

The pass is not stored in the page cache; the finished render is. The next request for the address gets React.

## The media head is read once for everyone

`themeAssets()` keeps media's head for five minutes and reads it once for all pages that wait (one fetch in flight).
A page that turns out not to be React's (`NotMine`) goes to PHP without waiting for the head at all.

## Keeping the limits consistent

The front's timeout must be larger than the render cap, or the front gives up before the service can decline:

```text
EXP_SSR_RENDER_WAIT_MS (3.5 s)  <  front timeout (5 s)
EXP_SSR_HEAD_TIMEOUT_MS (3 s)   <  EXP_SSR_RENDER_WAIT_MS
```

With vcc, raise the front's timeout with `--timeout=S` and the service's settings with `--env=`:

```bash
vcc node enable <site> --timeout=10 --env=EXP_SSR_API_TIMEOUT_MS=8000,EXP_SSR_RENDER_WAIT_MS=6000
```

A slow test installation (a CI job that has just been installed) sets all three higher; the extension's parity
workflow uses `60000` for `EXP_SSR_API_TIMEOUT_MS`, `EXP_SSR_RENDER_WAIT_MS` and `EXP_SSR_HEAD_TIMEOUT_MS`.

## Finding cap hits

```bash
grep '"pass":"render takes longer' /var/log/exp-react-ssr/example.log | tail
grep '"event":"render-failed"' /var/log/exp-react-ssr/example.log | tail
```

Many cap hits after a start mean a cold kernel or API; they disappear once the warm-up has rendered the pages.

## See also

- [The page cache](page-cache.md)
- [The warm-up crawl](warm-up.md)
- [Reading media's page head](media-head.md)
- [Performance tuning](performance-tuning.md)
- [Reference: environment variables](reference-environment.md)
