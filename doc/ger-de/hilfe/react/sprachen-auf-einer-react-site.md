---
title: Sprachen auf einer React-Site
audience: editor, website-creator, admin
category: languages
order: 37
summary: Mehrsprachige React-Sites - ein SSR-Dienst pro Sprach-Siteaccess, die Sprache in site.config.json, die übersetzte Fußzeilenzeile, und welche Oberflächentexte dem englischen Wortlaut von media folgen.
keywords: Sprachen, mehrsprachig, Übersetzung, Siteaccess, Sprache, en-US, de-DE, Content-Language, html lang, og:locale, footerNotice, ger, exp:react:config, i18n
type: help
---
# Sprachen auf einer React-Site

## Für Redakteure

Übersetzen Sie Inhalte wie immer in der Administration. Jede Sprache der Website ist ein Siteaccess (zum Beispiel
`site` und sein deutscher Siteaccess `ger`), und das React-Design zeigt jede Übersetzung in ihrem eigenen Siteaccess.

## Wie ein Sprach-Siteaccess ausgeliefert wird

- Ein SSR-Dienst rendert **einen** Siteaccess (`EXP_SSR_SITEACCESS`) unter einem Präfix. Eine zweite Sprache braucht
  einen zweiten Dienst mit eigenem Port und eigener `site.config.json` (`EXP_SSR_SITE_CONFIG`).
- `language` in dieser Datei setzt `<html lang>`, den Header `Content-Language` und `og:locale`.
- `exp:react:config --siteaccess=<Name>` schreibt die Datei aus den Einstellungen des Siteaccess, mit Site-Name,
  Beschreibung, Menüs und der für diesen Siteaccess **übersetzten Fußzeilenzeile**.

```bash
./console exp:react:config --siteaccess=ger --file=/etc/exp-react-ssr/ger.json
```

## Oberflächentexte

Die Texte in den React-Komponenten (Beschriftungen wie „Skip to main content“, die Farbmodus-Beschriftungen) folgen
dem englischen Wortlaut von media. Ein Siteaccess, dessen Oberfläche in einer anderen Sprache erscheinen soll, kann
beim PHP-Media-Design bleiben, bis diese Texte übersetzt sind: Wechseln Sie ihn mit `SiteDesign`
([Zurück zu media wechseln](zurueck-zu-media-wechseln.md)).

## Das Paket sevenx_multisite_react

Der Installer stellt den öffentlichen Siteaccess `site` und seine Übersetzung `ger` auf `react_media`. Die zweite
öffentliche Site (`bold`, `bold_ger`) bleibt bei media.

## Verwandte Seiten

- [Sprachen](../sprachen.md)
- [Die Datei site.config.json](die-datei-site-config-json.md)
