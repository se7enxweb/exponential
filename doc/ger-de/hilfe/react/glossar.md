---
title: Glossar zu Exponential React
audience: user, editor, website-creator, admin, hosting
category: support
order: 97
summary: Die Begriffe der Hilfe zu Exponential React - SSR, Hydration, react_media, der SSR-Dienst, PHP-Fallback, pass, Seitencache, API-Antwortcache, Leeren, Cache-Tags, Warm-up, site.config.json, enabledTypes, enabledModules, holdAliases, Parität, View Resolve, X-Exp-Self.
keywords: Glossar, Begriffe, SSR, serverseitiges Rendern, Hydration, react_media, media, SSR-Dienst, PHP-Fallback, pass, Seitencache, API-Antwortcache, leeren, Cache-Tags, Warm-up, site.config.json, enabledTypes, enabledModules, holdAliases, Parität, View Resolve, X-Exp-Self, Valkey
type: help
---
# Glossar zu Exponential React

| Begriff | Bedeutung |
|---|---|
| **API-Antwortcache** | der Speicher des SSR-Dienstes für GraphQL-Antworten, im Prozess oder in Valkey |
| **Cache-Tags** | Kennzeichen von allem, was eine Seite zeigt (`X-Exponential-Cache-Tags`); eine Veröffentlichung leert nach ihnen |
| **`enabledModules`** | die Modulseiten, die React rendert, in `site.config.json` |
| **`enabledTypes`** | die Inhaltsklassen, die React rendert, in `site.config.json` |
| **`holdAliases`** | Adressen, die bei PHP bleiben, jeweils mit Grund, in `site.config.json` |
| **Hydration** | der Browser übernimmt eine auf dem Server gerenderte Seite, damit Menüs und Schaltflächen funktionieren |
| **Leeren** | gecachte Seiten als veraltet markieren und API-Antworten verwerfen, nach Cache-Tag |
| **media** | das PHP-Design der Demo Fit & Healthy, die Referenz, der React entspricht |
| **Parität** | wie gleich eine React-Seite der Media-Seite unter derselben Adresse ist; gemessen mit `exp:react:parity` |
| **Pass** | der Dienst lehnt eine Seite ab (Status 501, `X-Exp-SSR: pass`), damit PHP sie ausliefert |
| **PHP-Fallback** | PHP-media liefert eine Seite, die React nicht liefert, erkennbar an `X-Exp-Render: php-fallback` |
| **`react_media`** | das React-Design; es hat keine Templates, daher fällt PHP auf media durch |
| **Seitencache** | der Speicher des SSR-Dienstes für gerenderte Seiten, über Neustarts hinweg auf der Platte |
| **`site.config.json`** | Site-Einstellungen und Schalter des SSR-Dienstes, zur Laufzeit gelesen |
| **SSR** | serverseitiges Rendern: React zeichnet das HTML auf dem Server |
| **SSR-Dienst** | das Node.js-Programm, das React-Seiten rendert, standardmäßig auf 127.0.0.1:7390 |
| **`sevenx_multisite_react`** | das Seitenpaket, das die Multisite mit React installiert |
| **`sevenx_themes_react`** | die Erweiterung mit dem React-Design und seinem Dienst |
| **Valkey** | ein quelloffener Schlüssel-Wert-Speicher (kompatibel mit Redis) zum Teilen von API-Antworten |
| **View Resolve** | der Kernel teilt dem Dienst mit, welches Media-Template für eine Seite gilt |
| **Warm-up** | der Dienst rendert Seiten vor den Besuchern: beim Start, nach dem Leeren, regelmäßig |
| **`X-Exp-Self`** | die Signatur der eigenen Anfragen der Installation, die der Request Shield erkennt |
