---
title: Suche auf einer React-Site
audience: user, editor, website-creator, admin
category: search
order: 9
summary: Das Suchfeld im Kopfbereich und die Suchseite der React-Site - Vorschläge beim Tippen, die Ergebnisseite mit Filtern und Seiten, wann React sie zeichnet und wann PHP, und warum die Ergebnisse denen des Media-Designs gleichen.
keywords: Suche, Suchseite, content/search, Suchfeld, Vorschläge, sitesuggest, Ergebnisse, Filter, Facetten, offset, Ansichtsparameter, SearchText, search.page, enabledModules, react
type: help
---
# Suche auf einer React-Site

## Das Suchfeld

Die Lupe im Kopfbereich öffnet auf jeder React-Seite das Suchfeld. Beim Tippen erscheinen Vorschläge darunter; Enter
oder die Suchschaltfläche öffnet die Suchseite mit Ihren Begriffen. Ohne JavaScript wird das Suchformular einfach
gesendet.

## Die Suchseite

Die Suchseite zeigt dieselben Ergebnisse in derselben Reihenfolge, mit denselben Filtern und Seitenzahlen wie das
Media-Design, denn beide stellen dem Kernel dieselbe Suche. Die Adresse trägt die Suche als Ansichtsparameter:

```text
https://www.example.com/react/content/search/(text)/smoothie
https://www.example.com/react/content/search/(text)/smoothie/(offset)/10
```

Ein alter Link mit `?SearchText=...` öffnet die leere Suchseite; suchen Sie von dort erneut.

## Wann React sie zeichnet

Die Suchseite gehört React, wenn all das zutrifft:

- `content/search` steht in `enabledModules` von `ssr/site.config.json` (in der mitgelieferten Datei von 0.0.1.6);
- die API der Installation bietet die Suchseite an: Der Siteaccess nennt `search` in
  `rest.ini [ApiOperationSettings] EnabledSetList[]`, auf einem Exponential-Kernel, der sie hat;
- der Besucher hat **keine Session**: Die Ergebnisse eines angemeldeten Besuchers folgen seinen Leserechten, also
  antwortet PHP.

Andernfalls antwortet die PHP-Suchseite, die genauso aussieht. PHP antwortet auch, wenn ein Treffer zu einer Klasse
gehört, die die Inhalts-API nicht ausliefert, oder ein Vimeo- oder Dailymotion-Video ist.

## Caching von Suchen

Jede Suche wird kurz aufbewahrt (60 Sekunden, `EXP_SSR_CACHE_TTL`), in einem eigenen Cache: nur im Speicher, höchstens
200 Suchen, bei jedem Leeren geleert. Eine neue Suche wird nie veraltet ausgeliefert.

## Verwandte Seiten

- [Suchen](../suchen.md): Suchen in der Administration und auf der Website
- [Modulseiten ein- und ausschalten](modulseiten-ein-und-ausschalten.md)
