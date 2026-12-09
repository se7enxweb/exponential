---
title: "Exponential React: hier beginnen"
audience: user, editor, website-creator, admin, hosting
category: website-creation
order: 1
summary: Was Exponential React ist - das Media-Design, von React auf dem Server gerendert, mit PHP als automatischem Fallback - und eine Übersicht über alle Hilfeseiten dazu, für Besucher, Redakteure, Website-Ersteller und Administratoren.
keywords: Exponential React, React, react_media, sevenx_themes_react, sevenx_multisite_react, serverseitiges Rendern, SSR, Node.js, Media-Design, Hilfe, Einstieg, Überblick
type: help
---
# Exponential React: hier beginnen

**Exponential React** ist die öffentliche Website des Media-Designs (die Demo-Site Fit & Healthy), gezeichnet von
React. Ein kleiner Node.js-Dienst rendert jede Seite auf dem Server, der Browser übernimmt sie (Hydration), und jede
Seite funktioniert auch ohne JavaScript. Inhalte, Adressen, Stylesheets und Markup sind die des PHP-Designs `media`:
Besucher sehen dieselbe Website, und Redakteure arbeiten in der Administration genau wie bisher.

Drei Pakete gehören dazu:

| Paket | Was es ist |
|---|---|
| `sevenx_themes_react` (Composer: `se7enxweb/sevenx-themes-react`) | Die Erweiterung mit dem Design `react_media` und seinem Node.js-SSR-Dienst |
| `sevenx_multisite_react` | Das Seitenpaket: die Media-Multisite mit dem öffentlichen Siteaccess auf `react_media` |
| `sevenx_themes_media` | Das PHP-Design `media`, dem React entspricht und auf das es zurückfällt |

Jede Seite, die React (noch) nicht rendert, liefert automatisch das PHP-Media-Design aus. Eine Website ist nie
unvollständig, und sie zeigt nie einen Fehler, weil der Node.js-Dienst beschäftigt ist oder nicht läuft.

## Für Besucher

- [Was Exponential React ist](was-exponential-react-ist.md)
- [Besuch ohne JavaScript](besuch-ohne-javascript.md)
- [Dunkelmodus und Farbmodi](dunkelmodus-und-farbmodi.md)
- [Barrierefreiheit](barrierefreiheit.md)
- [Die Browserprüfung: „Einen Moment, bitte“](die-browserpruefung-einen-moment-bitte.md)
- [Suche auf einer React-Site](suche-auf-einer-react-site.md)
- [Shop und Warenkorb](shop-und-warenkorb.md)
- [Formulare und das Kontaktformular](formulare-und-kontaktformular.md)
- [Anmelden und Ihr Konto](anmelden-und-ihr-konto.md)
- [Die 404- und Fehlerseiten](die-404-und-fehlerseiten.md)

## Für Redakteure

- [Eine React-Site bearbeiten](eine-react-site-bearbeiten.md)
- [Direkt auf der Seite bearbeiten](direkt-auf-der-seite-bearbeiten.md)
- [Wann Ihre Änderungen erscheinen](wann-ihre-aenderungen-erscheinen.md)
- [Vorschau und Versionsansicht](vorschau-und-versionsansicht.md)
- [Layouts und Blöcke auf React-Seiten](layouts-und-bloecke-auf-react-seiten.md)
- [Bilder auf React-Seiten](bilder-auf-react-seiten.md)
- [Rich Text und Inhaltsverzeichnisse](rich-text-und-inhaltsverzeichnisse.md)
- [Sprachen auf einer React-Site](sprachen-auf-einer-react-site.md)
- [FAQ für Redakteure](faq-fuer-redakteure.md)

## Für Website-Ersteller

- [Wie eine React-Seite entsteht](wie-eine-react-seite-entsteht.md)
- [Siteaccesses: react, site, admin und editor](siteaccesses-react-site-admin-editor.md)
- [Mit dem Seitenpaket installieren](mit-dem-seitenpaket-installieren.md) und [was der Installer tut](was-der-installer-tut.md)
- [React zu einer bestehenden Media-Site hinzufügen](react-zu-einer-bestehenden-media-site-hinzufuegen.md) und
  [zurück zu media wechseln](zurueck-zu-media-wechseln.md)
- [React und media vergleichen](react-und-media-vergleichen.md)
- [Die Demo-Site](die-demo-site.md)
- [Die Datei site.config.json](die-datei-site-config-json.md), [exp:react:config](site-einstellungen-schreiben-exp-react-config.md)
- [Seitentypen ein- und ausschalten](seitentypen-ein-und-ausschalten.md), [Modulseiten](modulseiten-ein-und-ausschalten.md),
  [eine Seite zurückhalten](eine-seite-bei-php-zurueckhalten.md)
- [Seiten, die React heute rendert](seiten-die-react-heute-rendert.md), [Blöcke, die React rendert](bloecke-die-react-rendert.md),
  [warum eine Seite bei PHP bleibt](warum-eine-seite-bei-php-bleibt.md)
- [Menüs und Fußzeile](menues-und-fusszeile.md), [Design und Stylesheets](design-und-stylesheets.md)
- [SEO und Head-Tags](seo-und-head-tags.md), [kanonische Adressen](kanonische-adressen-und-doppelte-inhalte.md)

## Für Administratoren

- [Den SSR-Dienst betreiben](den-ssr-dienst-betreiben.md): [mit vcc](mit-vcc-betreiben.md),
  [mit Velocity](mit-velocity-betreiben.md), [mit systemd und nginx](mit-systemd-und-nginx-betreiben.md)
- [Einstellungen des SSR-Dienstes](einstellungen-des-ssr-dienstes.md), [Zustandsprüfung und Protokolle](zustandspruefung-und-protokolle.md)
- [Der PHP-Fallback](der-php-fallback.md), [Zeitgrenzen beim Rendern](zeitgrenzen-beim-rendern.md),
  [React oder PHP: wer hat geantwortet?](react-oder-php-wer-hat-geantwortet.md)
- [Caching im Überblick](caching-im-ueberblick.md): [der SSR-Seitencache](der-ssr-seitencache.md),
  [der API-Antwortcache und Valkey](der-api-antwortcache-und-valkey.md),
  [Leeren mit dem Webhook](leeren-mit-dem-webhook.md), [von Hand leeren](von-hand-leeren.md),
  [Velocity, exphttpcache und ein CDN](velocity-exphttpcache-und-cdn-vor-react.md)
- [Sessions und angemeldete Besucher](sessions-und-angemeldete-besucher.md),
  [Rechte und was React zeigt](rechte-und-was-react-zeigt.md)
- [Der Request Shield und React](der-request-shield-und-react.md), [der öffentliche Leseschlüssel](der-oeffentliche-leseschluessel.md),
  [die GraphQL-API für den Siteaccess](die-graphql-api-fuer-den-siteaccess.md),
  [Sicherheit des SSR-Dienstes](sicherheit-des-ssr-dienstes.md)
- [Mit xne aktualisieren](mit-xne-aktualisieren.md), [das vorgebaute SSR-Bundle](das-vorgebaute-ssr-bundle.md),
  [mehrere Webknoten](mehrere-webknoten.md)

## Wenn etwas nicht stimmt

- [Fehlersuche](fehlersuche.md)
- [Eine Seite zeigt php-fallback](eine-seite-zeigt-php-fallback.md)
- [Eine Seite ist nach dem Veröffentlichen veraltet](veraltete-seite-nach-dem-veroeffentlichen.md)
- [Der Service Worker](der-service-worker.md)
- [Der Node.js-Dienst läuft nicht](der-node-dienst-laeuft-nicht.md)
- [Direktbearbeitung speichert nicht](direktbearbeitung-speichert-nicht.md)
- [FAQ](faq.md) und [Glossar](glossar.md)

## Verwandte Seiten

- Die eigenen Anleitungen der Erweiterung für React-Entwickler und Integratoren (Deutsch und Englisch):
  [Dokumentation von sevenx_themes_react](https://github.com/se7enxweb/sevenx_themes_react/blob/main/doc/ger-de/index.md)
- [Request Shield: hier beginnen](../request-shield/README.md)
- [Demomodus](../demomodus.md)
