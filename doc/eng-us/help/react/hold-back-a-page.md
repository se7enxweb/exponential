---
title: Hold back a page on PHP
audience: website-creator, admin
category: website-creation
order: 53
summary: Keep single addresses on the PHP media design with holdAliases in site.config.json - each with the reason, why that beats switching off a whole class, and how to release the page again.
keywords: holdAliases, hold back, held back, address, URL alias, reason, exception, differs, parity, video, release, site.config.json
type: help
---
# Hold back a page on PHP

When one page differs on React (for example a block shows more items than on media) and the rest of its class is
fine, keep just that address on PHP with **`holdAliases`**:

```json
"holdAliases": {
  "video": "its manual collection still shows more items than media",
  "news/an-example-page": "the reason, in plain words"
}
```

- The key is the URL alias **without** the siteaccess prefix and without a leading slash (`video`, not `/react/video`).
- The value is the reason, in plain words. It appears in `X-Exp-SSR-Reason: held back: <reason>` and reminds the next
  person why the page is held.
- The shipped file holds back `video`.

## Steps

1. Add the address and the reason, save (no restart needed).
2. The page was cached as React? Purge it, so the change takes effect at once:
   [Purging by hand](purging-by-hand.md).
3. Check: `curl -sI https://www.example.com/react/video | grep -i '^x-exp-render'` shows `php-fallback`.

## Release it

When the difference is fixed (a new extension release, a kernel fix), remove the entry, purge, and compare:

```bash
./console exp:react:parity --url=https://www.example.com/react/video
```

## Related pages

- [Switch page types on and off](switch-page-types-on-and-off.md)
- [Compare React and media](compare-react-and-media.md)
