---
title: Seitenanker gestalten
audience: designer
category: theme-design
order: 495
summary: Die Klassen und Custom Properties der Seitenanker für ein Design: der #-Link, die Hervorhebung des Ziels, der Platzhalter, die Liste On this page, html.exp-anchors-js, die Versätze für eine feste oder mitlaufende Kopfzeile mit und ohne JavaScript, Beispiele für hell und dunkel, Druck und reduzierte Bewegung.
keywords: Seitenanker, Anker-Link, Überschriften-Link, feste Kopfzeile, mitlaufende Kopfzeile, Dunkelmodus, exp-anchor, exp-anchor-target, exp-anchor-spacer, exp-toc, exp-anchors-js, --exp-anchor-color, --exp-anchor-highlight, --exp-anchor-offset, --exp-anchor-measured, --exp-toc-bg, scroll-padding-top, scroll-margin-top, page anchors, sticky header, dark mode
type: help
---
# Seitenanker gestalten

Diese Seite ist für Designer, deren Website Seitenanker eingeschaltet hat (`site.ini [PageAnchorSettings]
PageAnchors=enabled`). Der Kernel liefert ein Stylesheet mit, `design/standard/stylesheets/exp_anchors.css`, das das
Verhalten festlegt: den `#`-Link, der bis zum Darüberfahren verborgen ist, das Aufleuchten des Ziels, die auf
Smartphones geschlossene Liste, nichts davon im Druck. Das Aussehen liest es aus Custom Properties, sodass ein Design
in seinem eigenen Stylesheet einige Properties setzt, für hell und dunkel, und selten eine Regel überschreiben muss.

Einrichtung für eine Website: [Seitenanker](../../../anleitungen/seitenanker.md). Das Markup, das der Filter schreibt:
[Direkte Links zu Überschriften und Abschnitten](../../../funktionen/6.0/page-anchors.md#was-die-seite-bekommt).

## Inhalt

1. [Custom Properties](#custom-properties)
2. [Klassen](#klassen)
3. [Hell und dunkel](#hell-und-dunkel)
4. [Der Versatz für eine feste oder mitlaufende Kopfzeile](#der-versatz-für-eine-feste-oder-mitlaufende-kopfzeile)
5. [Die Liste "On this page"](#die-liste-on-this-page)
6. [Druck und reduzierte Bewegung](#druck-und-reduzierte-bewegung)
7. [Eine eigene Kopie des Stylesheets](#eine-eigene-kopie-des-stylesheets)

## Custom Properties

| Property | Standard | Verwendung |
|---|---|---|
| `--exp-anchor-color` | `currentColor` | der `#`-Link, sein Fokusrahmen, die Grundlage des Aufleuchtens |
| `--exp-anchor-highlight` | 18 % von `--exp-anchor-color` | das Aufleuchten des Abschnitts, auf dem ein Link landet |
| `--exp-anchor-offset` | `1rem` | was den oberen Rand des Fensters verdeckt, für Besucher ohne JavaScript; je Breakpoint setzen |
| `--exp-anchor-measured` | vom Skript gesetzt | der gemessene Versatz (Leisten aus `OffsetSelectors` plus `OffsetGap`); nicht selbst setzen |
| `--exp-toc-bg` | `transparent` | der Hintergrund der Liste |
| `--exp-toc-border` | 18 % der Textfarbe | der Rahmen der Liste |
| `--exp-toc-color` | `inherit` | der Text der Liste |
| `--exp-toc-radius` | `8px` | die Ecken der Liste |

Der Scroll-Abstand der Seite ist `var(--exp-anchor-measured, var(--exp-anchor-offset, 1rem))`: der gemessene Wert,
wenn das Skript läuft, ohne es der Wert des Designs.

## Klassen

| Klasse | An | Bedeutung |
|---|---|---|
| `.exp-anchor` | dem `<a>` hinter einer Überschrift | der `#`-Link; verborgen, bis die Überschrift berührt oder fokussiert wird, auf Touch-Geräten immer mit 55 % sichtbar |
| `.exp-anchor-target` | dem Ziel eines angeklickten Links | für 4 Sekunden gesetzt: das Aufleuchten, bei reduzierter Bewegung ein fester Rahmen |
| `.exp-anchor-spacer` | einem `<div>` am Ende von `<body>` | Platz, damit ein Abschnitt am Ende einer kurzen Seite den oberen Rand erreicht; `aria-hidden`, im Druck ausgeblendet |
| `.exp-toc` | dem `<nav>` der Liste | die Liste "On this page"; `.is-open`, wenn sie auf einem Smartphone geöffnet ist |
| `.exp-toc-title` | `<p>` | enthält die Schaltfläche und den einfachen Titel |
| `.exp-toc-toggle` | `<button>` | öffnet und schließt die Liste auf Smartphones (`aria-expanded`) |
| `.exp-toc-heading` | `<span>` | der Titel auf breiten Bildschirmen |
| `.exp-toc-list` | `<ol>` | die Liste; verschachtelte `<ol>` für die nächste Ebene |
| `.exp-toc-item`, `.exp-toc-level-2`, `.exp-toc-level-3` | `<li>` | ein Eintrag und seine Überschriftenebene |
| `html.exp-anchors-js` | `<html>` | vom Skript gesetzt, bevor die Seite gezeichnet wird: Die Liste beginnt auf Smartphones geschlossen, ohne Sprung |

Halten Sie jede Regel in einem Stylesheet des Designs: kein `style=""` in Templates
([Kein Inline-CSS](kein-inline-css.md)).

## Hell und dunkel

```css
/* extension/mysite/design/mysite/stylesheets/anchors.css */
:root {
  --exp-anchor-color: var(--brand-accent, #1d4ed8);
  --exp-anchor-highlight: rgba(29, 78, 216, 0.14);
  --exp-toc-bg: var(--surface-2, #f8fafc);
  --exp-toc-border: var(--line, #e2e8f0);
  --exp-toc-color: inherit;
  --exp-toc-radius: var(--radius, 8px);
}

/* dunkel: der eigene Umschalter des Designs und die Systemeinstellung */
html[data-theme="dark"] {
  --exp-anchor-color: #93c5fd;
  --exp-anchor-highlight: rgba(147, 197, 253, 0.18);
  --exp-toc-bg: #0f172a;
  --exp-toc-border: #334155;
}
@media (prefers-color-scheme: dark) {
  html:not([data-theme="light"]) {
    --exp-anchor-color: #93c5fd;
    --exp-anchor-highlight: rgba(147, 197, 253, 0.18);
    --exp-toc-bg: #0f172a;
    --exp-toc-border: #334155;
  }
}
```

Prüfen Sie das `#` und die Liste gegen ihre Hintergründe in beiden Modi (mindestens 4,5:1 für den Text,
[Farbkontrast](farbkontrast.md)); die Hervorhebung ist ein Farbton und braucht keinen eigenen Kontrast, darf aber den
Text darunter nicht verdecken.

## Der Versatz für eine feste oder mitlaufende Kopfzeile

Mit JavaScript misst das Skript die in `OffsetSelectors` genannten Leisten und schreibt `--exp-anchor-measured`; das
Design braucht nichts weiter. Ohne JavaScript entscheidet `--exp-anchor-offset`; setzen Sie ihn also je Breakpoint auf
die Höhe dessen, was bei dieser Breite oben verdeckt, plus einen Abstand von etwa 8 Pixeln:

```css
:root { --exp-anchor-offset: 72px; }
@media (min-width: 768px)  { :root { --exp-anchor-offset: 88px; } }
@media (min-width: 1200px) { :root { --exp-anchor-offset: 112px; } }

/* ein eigenes scroll-margin-top des Themes würde sich zum Versatz addieren */
[id] { scroll-margin-top: 0 !important; }
```

So messen Sie die Werte:
[Seitenanker testen und Fehler suchen](../../../anleitungen/seitenanker-testen-und-fehlersuche.md#die-versätze-ohne-javascript-messen).
Ein Design, das mehrere Domains mit verschiedenen Kopfzeilen nutzen, setzt die Versätze je Domain: Ein Siteaccess
lässt `Stylesheet` auf eine eigene Datei zeigen, oder das Design grenzt die Regeln über eine Klasse an `<html>` oder
`<body>` ab.

## Die Liste "On this page"

Die Liste ist optional (`Toc=disabled` schaltet sie aus). Wenn ein Design sie nutzt, setzt es meist nur die vier
Properties `--exp-toc-*`. Weitere Gestaltung geht über die Klassen:

```css
.exp-toc { max-width: 40rem; }
.exp-toc-list { list-style: decimal; }
.exp-toc-level-3 { font-size: 0.9em; }
@media (min-width: 1200px) {
  .sidebar .exp-toc { position: sticky; top: calc(var(--exp-anchor-offset) + 1rem); }
}
```

Ein Template setzt die Liste mit `<!--exp-anchors:toc-->` an eine andere Stelle (etwa in eine Seitenleiste) und hält
sie mit `<!--exp-anchors:no-toc-->` von einer Seite fern. Bei Breiten unter 48em ist
`.exp-anchors-js .exp-toc:not(.is-open) .exp-toc-list` ausgeblendet und die Schaltfläche sichtbar; behalten Sie
diesen Breakpoint oder überschreiben Sie die drei Regeln dieser Media Query gemeinsam.

## Druck und reduzierte Bewegung

- **Druck**: `.exp-anchor`, `.exp-toc` und `.exp-anchor-spacer` sind ausgeblendet, und das Aufleuchten ist aus. Das
  Druck-Stylesheet eines Designs braucht für sie nichts ([Druck-Stylesheets](druck-stylesheets.md)).
- **Reduzierte Bewegung** (`prefers-reduced-motion: reduce`): kein weiches Scrollen, und das Ziel bekommt statt des
  Aufleuchtens einen 2-Pixel-Rahmen in `--exp-anchor-color` ([Reduzierte Bewegung](reduzierte-bewegung.md)).
- **Fokus**: `.exp-anchor:focus-visible` hat einen 2-Pixel-Rahmen in `--exp-anchor-color`; entfernen Sie ihn nicht
  ([Tastatur und Fokus](tastatur-und-fokus.md)).

## Eine eigene Kopie des Stylesheets

Ein Design, das das mitgelieferte Stylesheet ganz ersetzen will, kopiert es in sein eigenes `stylesheets/` und setzt
`site.ini [PageAnchorSettings] Stylesheet` darauf (ein Pfad ab dem Web-Root). Behalten Sie die Regeln für
`.exp-anchors-js`, den Druck und die reduzierte Bewegung. Ein Design, das Stylesheet und Skript über seine eigenen
Listen lädt, setzt `InjectAssets=disabled`; das Skript braucht dann seine Einstellungen als `data-offset-selectors`,
`data-offset-fallback` und `data-offset-gap` an seinem `<script>`-Tag, die der Filter nur schreibt, wenn er das Tag
selbst einfügt.

## Verwandte Seiten

- [Seitenanker](../../../anleitungen/seitenanker.md)
- [Landmarks und Überschriften](landmarks-und-ueberschriften.md)
- [Dunkelmodus im Überblick](dunkelmodus-ueberblick.md)
- [Design-Tokens](design-tokens.md)
