---
title: SEO and head tags on a React site
audience: website-creator, sales-marketing, editor
category: website-creation
order: 58
summary: What search engines get from a React page - complete server HTML, the title, description, canonical address, Open Graph and Twitter tags, structured data and status codes, all as the media design writes them - and how to check a page.
keywords: SEO, search engines, head, title, meta description, canonical, Open Graph, og:title, og:description, og:url, og:locale, twitter:card, JSON-LD, BreadcrumbList, structured data, status codes, sitemap, robots.txt
type: help
---
# SEO and head tags on a React site

Search engines get **finished HTML**: the page is rendered on the server, and nothing in the head depends on
JavaScript.

## The head of every React page

| Tag | Value |
|---|---|
| `<title>` | the page's name, then " - " and the site name (the front page: its name only) |
| `meta name="description"` | the page's intro without markup, up to 160 characters, else the site description |
| `link rel="canonical"` | the page's address in the main siteaccess |
| `og:site_name`, `og:type`, `og:title`, `og:description`, `og:url`, `og:locale` | as media writes them |
| `twitter:card`, `twitter:title`, `twitter:description` | as media writes them |
| JSON-LD | a breadcrumb list and the web page |
| `<html lang>` | the siteaccess's language |

The head is compared with media's by `exp:react:parity`, which prints a head similarity next to the body similarity.

## Status codes

- A React page answers `200`; an author page `302` to the site root, as media does.
- A missing page answers `404` with the "We couldn't find that page" page.
- Pages served by PHP keep the kernel's own codes.

## Sitemaps and robots.txt

The HTML site map (`content/view/sitemap/<id>`) can be drawn by React. XML sitemaps, `robots.txt`, RSS feeds and
downloads are always served by PHP, for both designs.

## Check a page

```bash
curl -s https://www.example.com/react/recipes | grep -Eo '<(title|meta|link rel="canonical")[^>]*>' | head -20
```

## Related pages

- [Canonical addresses and duplicate content](canonical-addresses-and-duplicate-content.md)
- [Rich text and tables of contents](rich-text-and-tables-of-contents.md)
