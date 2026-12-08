---
title: "Die React-Demo: react.demo.exponential.earth"
audience: user, editor, website-creator, sales-marketing, non-technical
category: getting-started
order: 46
summary: Die öffentliche Demo von Exponential React - die Site Fit & Healthy, von React gerendert, an der Wurzel von react.demo.exponential.earth, das reine Media-Design unter /site/ zum Vergleich, tägliche Neuinstallation aus dem Seitenpaket, und der Demomodus.
keywords: Demo, react.demo.exponential.earth, Fit & Healthy, ausprobieren, vergleichen, /site/, Demomodus, Neuinstallation, sevenx_multisite_react, SQLite, öffentliche Demo
type: help
---
# Die React-Demo: react.demo.exponential.earth

**https://react.demo.exponential.earth/** ist die öffentliche Demo von Exponential React: die Demo-Site
Fit & Healthy, installiert aus dem Seitenpaket `sevenx_multisite_react` und von React gerendert.

## Was Sie ausprobieren können

| Adresse | Was sie zeigt |
|---|---|
| `/` | die Website, von React gerendert (der Siteaccess `react` ist der Standard) |
| `/site/` | dieselbe Website mit dem reinen PHP-Media-Design, zum Vergleich |
| `/recipes`, `/fitness/...` | eine Kategorie und Artikel, von React gezeichnet |

Sehen Sie sich in den Entwicklerwerkzeugen Ihres Browsers den Antwort-Header `X-Exp-Render` an: `react-ssr` für
React, `php-fallback`, wo das PHP-Design antwortet.

## Demomodus

Die Demo läuft im Demomodus: Ihre Administrator-Anmeldung ist veröffentlicht, damit jeder die Administration
ausprobieren kann, und niemand kann das Administrator-Passwort ändern oder zurücksetzen. Siehe
[Demomodus](../demomodus.md). Weil die Demo jeden Tag neu installiert wird (unten), ist alles, was Sie dort ändern,
am nächsten Morgen wieder weg.

## Jeden Tag neu

Die Demo wird jeden Tag aus dem Seitenpaket neu installiert, mit dem geprüften vorgebauten SSR-Bundle des aktuellen
Releases der Erweiterung. Neue React-Seiten erscheinen dort, sobald ein Release sie einschaltet.

## Verwandte Seiten

- [Was Exponential React ist](was-exponential-react-ist.md)
- [Mit dem Seitenpaket installieren](mit-dem-seitenpaket-installieren.md)
