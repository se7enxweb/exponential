---
title: Was Exponential React ist
audience: user, editor, website-creator, non-technical
category: getting-started
order: 2
summary: Exponential React in einfachen Worten - dieselbe Media-Site, von React auf dem Server gezeichnet und vom Browser übernommen, mit dem PHP-Design als Sicherheitsnetz - und was Besucher, Redakteure und Administratoren davon merken.
keywords: Exponential React, React, was ist, serverseitiges Rendern, SSR, Hydration, react_media, media, Fit & Healthy, Node.js, Fallback, einfach erklärt
type: help
---
# Was Exponential React ist

Exponential React zeichnet die öffentlichen Seiten einer Website mit **React**, der JavaScript-Bibliothek für
Benutzeroberflächen, während die Inhalte in Exponential bleiben.

## Dieselbe Website, anders gezeichnet

Das Media-Design (`media`) ist das PHP-Design der Demo-Site Fit & Healthy. Seine React-Kopie heißt **`react_media`**.
Beide verwenden:

- dieselben Inhalte aus derselben Datenbank;
- dieselben Adressen (URL-Aliase, Ansichtsparameter, Weiterleitungen);
- dieselben Stylesheets, Schriften und Bilder, unverändert;
- dasselbe Markup, Seite für Seite verglichen mit dem Befehl `exp:react:parity`.

Wer eine React-Seite und dieselbe Seite in PHP öffnet, sieht dieselbe Seite.

## Was beim Öffnen einer Seite geschieht

1. Der Webserver gibt die Anfrage an den **SSR-Dienst** weiter, ein kleines Node.js-Programm auf demselben Server.
2. Der Dienst fragt die GraphQL-API von Exponential nach dem Inhalt der Seite und rendert mit React das vollständige
   HTML.
3. Der Browser zeigt die fertige Seite sofort, lädt dann ein kleines Skript und übernimmt die Seite (Hydration):
   Menüs, Suchfeld und Farbmodus-Schalter werden bedienbar.

Rendert der Dienst eine Seite nicht oder antwortet er nicht rechtzeitig, liefert der Webserver dieselbe Seite aus PHP.
Der Antwort-Header `X-Exp-Render` sagt, wer geantwortet hat: `react-ssr` oder `php-fallback`.

## Was jede Gruppe merkt

| Wer | Was sich ändert |
|---|---|
| Besucher | Meist nichts, außer schnellen Seiten. Alles funktioniert auch ohne JavaScript. |
| Redakteure | Nichts in der Administration. Angemeldete Redakteure können zusätzlich Titel und Einleitung einer Seite direkt auf der Seite ändern. |
| Website-Ersteller | Eine Datei, `ssr/site.config.json`, schaltet Seitentypen und Modulseiten einzeln auf React. |
| Administratoren | Ein weiterer Dienst (Node.js 22 oder neuer), mit eigenen Caches, Zustandsprüfung und Protokoll. |

## Optional und umkehrbar

`react_media` ist eine Ergänzung, nie ein Ersatz. Eine Website wechselt jederzeit und in beide Richtungen zwischen
`media` und `react_media`; Inhalte, Adressen und Einstellungen sind gemeinsam. Siehe
[Zurück zu media wechseln](zurueck-zu-media-wechseln.md).

## Verwandte Seiten

- [Wie eine React-Seite entsteht](wie-eine-react-seite-entsteht.md)
- [Seiten, die React heute rendert](seiten-die-react-heute-rendert.md)
- [Exponential React: hier beginnen](README.md)
