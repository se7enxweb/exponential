---
title: Kanonische Adressen und doppelte Inhalte
audience: website-creator, sales-marketing, admin
category: website-creation
order: 59
summary: Warum ein React-Test-Siteaccess neben der Media-Site in Suchmaschinen nicht mit ihr konkurriert - die kanonische Adresse zeigt auf den Haupt-Siteaccess - und was zu beachten ist, wenn die React-Site einen eigenen Host bekommt.
keywords: canonical, kanonisch, doppelte Inhalte, Duplicate Content, SEO, Test-Siteaccess, /react/, Präfix, eigener Host, Haupt-Siteaccess, Suchmaschinen, Index, EXP_SSR_SITE_URL
type: help
---
# Kanonische Adressen und doppelte Inhalte

Ein Test-Siteaccess wie `/react/` zeigt dieselben Inhalte wie die Hauptsite. Suchmaschinen könnten zwei Kopien jeder
Seite sehen. Das React-Design verhindert das wie media: Jede Seite nennt ihre **kanonische Adresse**, die Adresse
der Seite im Haupt-Siteaccess, ohne das Präfix `/react`.

```html
<!-- auf https://www.example.com/react/recipes -->
<link rel="canonical" href="https://www.example.com/recipes">
```

So zählen Suchmaschinen die Seite der Hauptsite, und die React-Kopie konkurriert nicht mit ihr.

## Modulseiten

Modulseiten (Suchseite, Warenkorb, Formular „Passwort vergessen“) nennen als kanonische Adresse die Startseite der
Site, wie bei media.

## Wenn die React-Site die Hauptsite ist

Auf einer Installation, deren Standard-Siteaccess der React-Siteaccess ist (wie im Paket `sevenx_multisite_react`
oder auf der Demo mit `/` in React), ist die kanonische Adresse einfach die eigene Adresse der Seite.

## Eine React-Site auf eigenem Host

Die kanonische Adresse entsteht aus `EXP_SSR_SITE_URL` des Dienstes (dem Origin der Site) und der Adresse der Seite.
Liefern Sie den React-Siteaccess unter einem eigenen Host aus, entscheiden Sie, welchen Host Suchmaschinen zählen
sollen, und setzen Sie `EXP_SSR_SITE_URL` auf diesen Origin. Der Dienst erreicht die Site (ihre API und den Head von
media) unter diesem Origin, sofern `EXP_SSR_API_URL` keinen anderen nennt; der Host muss also für den Siteaccess
antworten.

## Verwandte Seiten

- [SEO und Head-Tags](seo-und-head-tags.md)
- [Siteaccesses: react, site, admin und editor](siteaccesses-react-site-admin-editor.md)
