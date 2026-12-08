---
title: Design und Stylesheets einer React-Site
audience: website-creator, designer, theme-designer
category: website-creation
order: 57
summary: Das React-Design verwendet die Stylesheets, Schriften und Bilder des Media-Designs unverändert, liest den Head von media, um genau dieselben Dateien zu verlinken, und übernimmt jede Designänderung an media - was das für Designer heißt und wo sie das Aussehen ändern.
keywords: Design, Stylesheets, CSS, media, react_media, Theme, Schriften, Packer, ezjscore, Head, Farben, Dunkelmodus, Aussehen, Design ändern, Fork
type: help
---
# Design und Stylesheets einer React-Site

## Dieselben Stylesheets, unverändert

`react_media` bringt **keine eigenen Stylesheets** mit. Seine Seiten verlinken genau die Stylesheets des Designs
`media`, gepackt wie auf der PHP-Site. Der SSR-Dienst liest den Head der Seite von media (alle fünf Minuten, mit
`X-Exp-SSR: off`) und verlinkt dieselben Dateien, zusammen mit dem ersten Head-Skript von media, dem
Farbmodus-Schutz.

Daher gilt:

- jede Änderung an den Stylesheets von media erreicht auch die React-Seiten;
- Farben, Schriften, Abstände und die Modi hell, dunkel und dunkler sind die von media;
- ein Designer arbeitet an einer Stelle: im Media-Design.

## Das Aussehen ändern

1. Ändern Sie das Stylesheet im Media-Design wie für die PHP-Site.
2. Spielen Sie es wie gewohnt für Stylesheets aus (die gepackten Dateien und den template-block-Cache).
3. Prüfen Sie beide Designs: `./console exp:react:parity --url=<Seite> --screens=<Verzeichnis>`.

## Markup

React schreibt das Markup von media: dieselben Elemente und Klassen wie die Templates von media, damit die
Stylesheets passen. Markup-Änderungen werden in den React-Komponenten der Erweiterung gemacht, passend zur
Template-Änderung in media; das ist Arbeit für Entwickler (siehe die Anleitungen der Erweiterung zum Schreiben eines
Blocks und zum Theming).

## Ihr eigenes Design

Das React-Design ist zum Kopieren gebaut: Eine Website mit einem anderen Design kann die Erweiterung forken und mit
den Komponenten von media beginnen. Die Anleitung „Fork us please!“ der Erweiterung erklärt, wie.

## Verwandte Seiten

- [Dunkelmodus und Farbmodi](dunkelmodus-und-farbmodi.md)
- [Dokumentation von sevenx_themes_react](https://github.com/se7enxweb/sevenx_themes_react/blob/main/doc/ger-de/index.md)
