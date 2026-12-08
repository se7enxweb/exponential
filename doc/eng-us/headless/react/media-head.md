# Reading media's page head (stylesheets and head scripts)
> Exponential React · developer and operations guide · [All pages](README.md)

A React page links exactly the stylesheets the PHP media page links. This page explains how the SSR service finds
them, how often, what happens when the read fails, and what that means for deploying stylesheet changes. The code is
`ssr/src/theme.ts`.

## Why the service reads media's head

media's stylesheets are bundled by the ezjscore packer into files whose names carry a hash
(`/var/site/cache/public/stylesheets/<hash>_<n>.css`). The names change whenever the packed files change. Instead of
computing them, the service asks the PHP page of its own siteaccess and takes what media links.

## The request

```ts
const headers: Record<string, string> = { 'X-Exp-SSR': 'off', 'User-Agent': 'exp-react-ssr' };
const sig = sign ? sign(`${siteUrl}${prefix}/`, 'GET') : null;
if (sig) headers['X-Exp-Self'] = sig;
const res = await fetchImpl(`${siteUrl}${prefix}/`, { headers, signal: AbortSignal.timeout(timeoutMs) });
```

- `X-Exp-SSR: off` makes the front serve PHP media for the front page of the siteaccess.
- `X-Exp-Self` (the request shield's own-request signature) lets the request past the shield's visitor checks.
- `EXP_SSR_HEAD_TIMEOUT_MS` (3000 ms) is the longest the read may take, because a visitor's page may wait for it.

## What is taken

`extractThemeAssets()` reads the part before `<body`:

| Taken | Rule |
|---|---|
| stylesheets | every `<link rel="stylesheet">` that is not `media="print"`, in order, with the site's origin stripped |
| head scripts | only the first `<script src=...>`: media's color mode guard, which runs before paint |

A head without any stylesheet is an error (`media page head has no stylesheet`).

## Caching and failures

| Situation | Result |
|---|---|
| a head read less than five minutes ago | used as it is (`TTL_MS`) |
| several pages need the head at once | one read; they all wait for it |
| the read fails, an earlier head is kept | the last good head is used until a read succeeds again |
| the read fails, no head yet | `ThemeUnavailable`: the page goes to PHP at once, reason `media head unavailable: <message>`, not cached |

A page that turns out not to be React's (a decline) never waits for the head.

## Consequences for deployments

- After a stylesheet change in media (or a packer cache clear), React pages pick up the new bundle within five
  minutes; purge the pages if they must change at once.
- A packer bundle that answers 404 on the PHP page does the same on React pages: both link the same file.
- A front page of the siteaccess that answers anything but 2xx (maintenance, an error) leaves new React pages to PHP
  until it is back; cached pages keep being served.

## Checking it

```bash
# what media links
curl -s -H 'X-Exp-SSR: off' https://www.example.com/react/ | grep -o '<link[^>]*stylesheet[^>]*>'
# what React links
curl -s https://www.example.com/react/ | grep -o '<link[^>]*stylesheet[^>]*>'
```

The two lists must be identical; the parity gate's head diff checks it on every page.

## The log line for a failed read

```json
{"time":"...","rid":"...","path":"/react/recipes","status":501,"pass":"media head unavailable: media page head answered 503"}
```

## See also

- [The document head](head-and-seo.md)
- [The render cap](render-wait-cap.md)
- [The request shield and the SSR service](request-shield-interplay.md)
- [Parity: the head diff](parity-head-diff.md)
