---
title: Rich Text und Inhaltsverzeichnisse auf React-Seiten
audience: editor
category: editing
order: 36
summary: Rich-Text-Felder - Überschriften, Links, Einbettungen, Inhaltsverzeichnisse - erscheinen auf React-Seiten wie im Media-Design, mit denselben Ankern; Links auf eine Überschrift funktionieren weiter, und die Meta-Beschreibung kommt aus der Einleitung.
keywords: Rich Text, XML-Text, Überschriften, Inhaltsverzeichnis, eztoc, Anker, Links, Einbettung, Einleitung, Meta-Beschreibung, Sponsorenhinweis
type: help
---
# Rich Text und Inhaltsverzeichnisse auf React-Seiten

Schreiben Sie Rich Text wie immer in der Administration. Die React-Site zeichnet ihn mit demselben Markup wie das
Media-Design.

## Inhaltsverzeichnisse und Anker

Artikel und Rezepte mit Inhaltsverzeichnis erhalten in React dieselben Überschriften-Anker wie in media (zum Beispiel
`#eztoc1`), ab 0.0.1.5. Ein Link auf eine Überschrift einer Seite funktioniert weiter, egal welches Design sie
ausliefert.

## Einleitung und Beschreibung

Die **Einleitung** der Seite ist zugleich ihre Beschreibung für Suchmaschinen und beim Teilen: die Einleitung ohne
Markup, auf 160 Zeichen gekürzt. Eine Seite ohne Einleitung verwendet die Beschreibung der Site. Schreiben Sie
Einleitungen als ein oder zwei klare Sätze.

## Gesponserte Inhalte

Artikel mit Sponsor zeigen den Sponsorenhinweis („Produced by ... with ...“) dort, wo media ihn zeigt.

## Einbettungen und Links

Eingebettete Einträge und Links im Rich Text zeigen auf dieselben Adressen wie in media; innerhalb des
React-Siteaccess behalten sie sein Präfix (zum Beispiel `/react/...`).

## Verwandte Seiten

- [Inhalte anlegen und bearbeiten](../inhalte-bearbeiten.md)
- [SEO und Head-Tags](seo-und-head-tags.md)
