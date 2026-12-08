---
title: Search on a React site
audience: user, editor, website-creator, admin
category: search
order: 9
summary: The header search box and the search page of the React site - suggestions while typing, the results page with its filters and pages, when React draws it and when PHP does, and why results match the media design.
keywords: search, search page, content/search, search box, suggestions, sitesuggest, results, filters, facets, offset, view parameters, SearchText, search.page, enabledModules, react
type: help
---
# Search on a React site

## The search box

The magnifier in the header opens the search box on every React page. While you type, suggestions appear below it;
Enter or the search button opens the search page with your words. Without JavaScript, the search form simply posts.

## The search page

The search page shows the same results, in the same order and with the same filters and page numbers as on the
media design, because both ask the same search of the kernel. The address carries the search as view parameters:

```text
https://www.example.com/react/content/search/(text)/smoothie
https://www.example.com/react/content/search/(text)/smoothie/(offset)/10
```

An old link with `?SearchText=...` opens the empty search page; search again from there.

## When React draws it

The search page is React's when all of this holds:

- `content/search` is in `enabledModules` of `ssr/site.config.json` (it is in the shipped file of 0.0.1.6);
- the installation's API offers the search page: the siteaccess lists `search` in
  `rest.ini [ApiOperationSettings] EnabledSetList[]`, on an Exponential kernel that has it;
- the visitor has **no session**: a signed-in visitor's results follow that visitor's read rights, so PHP answers.

Otherwise the PHP search page answers, which looks the same. PHP also answers when a hit is of a class the content
API does not serve, or a Vimeo or Dailymotion video.

## Caching of searches

Each search is kept for a short time (60 seconds, `EXP_SSR_CACHE_TTL`) in a cache of its own: in memory only, at most
200 searches, emptied by every purge. A new search is never served stale.

## Related pages

- [Searching](../searching.md): searching in the administration and on the site
- [Switch module pages on and off](switch-module-pages-on-and-off.md)
