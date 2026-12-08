---
title: SEO und Head-Tags auf einer React-Site
audience: website-creator, sales-marketing, editor
category: website-creation
order: 58
summary: Was Suchmaschinen von einer React-Seite bekommen - vollständiges Server-HTML, Titel, Beschreibung, kanonische Adresse, Open-Graph- und Twitter-Tags, strukturierte Daten und Statuscodes, alles so, wie das Media-Design sie schreibt - und wie Sie eine Seite prüfen.
keywords: SEO, Suchmaschinen, Head, Titel, Meta-Beschreibung, canonical, kanonisch, Open Graph, og:title, og:description, og:url, og:locale, twitter:card, JSON-LD, BreadcrumbList, strukturierte Daten, Statuscodes, Sitemap, robots.txt
type: help
---
# SEO und Head-Tags auf einer React-Site

Suchmaschinen erhalten **fertiges HTML**: Die Seite wird auf dem Server gerendert, und nichts im Head hängt von
JavaScript ab.

## Der Head jeder React-Seite

| Tag | Wert |
|---|---|
| `<title>` | der Name der Seite, dann „ - “ und der Site-Name (die Startseite: nur ihr Name) |
| `meta name="description"` | die Einleitung der Seite ohne Markup, bis 160 Zeichen, sonst die Beschreibung der Site |
| `link rel="canonical"` | die Adresse der Seite im Haupt-Siteaccess |
| `og:site_name`, `og:type`, `og:title`, `og:description`, `og:url`, `og:locale` | wie media sie schreibt |
| `twitter:card`, `twitter:title`, `twitter:description` | wie media sie schreibt |
| JSON-LD | ein Brotkrümelpfad und die Webseite |
| `<html lang>` | die Sprache des Siteaccess |

`exp:react:parity` vergleicht den Head mit dem von media und gibt neben der Body-Ähnlichkeit eine Head-Ähnlichkeit
aus.

## Statuscodes

- Eine React-Seite antwortet mit `200`; eine Autorenseite mit `302` zur Wurzel der Site, wie bei media.
- Eine fehlende Seite antwortet mit `404` und der Seite „We couldn't find that page“.
- Von PHP gelieferte Seiten behalten die eigenen Codes des Kernels.

## Sitemaps und robots.txt

Die HTML-Sitemap (`content/view/sitemap/<ID>`) kann React zeichnen. XML-Sitemaps, `robots.txt`, RSS-Feeds und
Downloads liefert immer PHP, für beide Designs.

## Eine Seite prüfen

```bash
curl -s https://www.example.com/react/recipes | grep -Eo '<(title|meta|link rel="canonical")[^>]*>' | head -20
```

## Verwandte Seiten

- [Kanonische Adressen und doppelte Inhalte](kanonische-adressen-und-doppelte-inhalte.md)
- [Rich Text und Inhaltsverzeichnisse](rich-text-und-inhaltsverzeichnisse.md)
