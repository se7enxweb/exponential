---
title: Barrierefreiheit auf einer React-Site
audience: user, editor, website-creator, designer
category: getting-started
order: 7
summary: Was das React-Design für Barrierefreiheit tut - vollständiges HTML ohne JavaScript, Sprunglink, Seitensprache, ARIA an Menüs und Suche, Tastaturbedienung, Fokusrückgabe, angesagte Farbmodi - und wie Sie es prüfen.
keywords: Barrierefreiheit, a11y, Screenreader, Tastatur, Sprunglink, ARIA, aria-expanded, Fokus, Live-Bereich, Alternativtext, Zoom, 200 Prozent, Kontrast, WCAG, axe, Lighthouse
type: help
---
# Barrierefreiheit auf einer React-Site

Das React-Design übernimmt das Markup und die Fokus-Stile von media und hält die ganze Seite vor und ohne JavaScript
bedienbar.

## Was jede Seite hat

| Teil | Was es tut |
|---|---|
| Sprunglink | „Skip to main content“, als Erstes auf der Seite, springt zum Hauptinhalt |
| Seitensprache | `<html lang>` ist die Sprache des Siteaccess (zum Beispiel `en-US`) |
| Hauptmenü-Schalter | heißt „Menu“ und sagt, ob das Menü offen ist (`aria-expanded`) |
| Suche | ein beschriftetes Suchformular (`role="search"`); Vorschläge in einer Listbox mit Live-Status |
| Benutzermenü | öffnet mit der Pfeiltaste nach unten; Pfeil hoch, Pfeil runter, Pos1 und Ende wechseln zwischen den Links; der Fokus kehrt zum Schalter zurück |
| Escape und Klick daneben | schließen das offene Feld und geben den Fokus zurück |
| Farbmodus-Schalter | seine Beschriftung nennt den Modus; der Wechsel wird angesagt |
| Symbole | dekorativ, vor Screenreadern verborgen; der Text steht daneben |
| Teilen-Schaltflächen | heißen „Share on ...“ |

## Tastatur

Mit Tab durch Kopfbereich, Menü, Suche und Benutzermenü; Escape schließt jedes Feld; der Fokusrahmen bleibt sichtbar.
Jeder Link und jedes Formular funktioniert allein mit der Tastatur, auch bevor die Seite hydratisiert ist.

## Bilder

Bilder von Einträgen tragen den Namen des Inhalts als Alternativtext, wie in media; rein schmückende Bilder haben einen
leeren. Breite und Höhe sind angegeben, wo bekannt, damit die Seite beim Laden der Bilder nicht springt, was auch
Nutzern von Zoom und Bildschirmlupe hilft.

## Eine Seite prüfen

- Zoom: Sehen Sie sich die Seite bei 1440 Pixel Breite und bei 960 Pixel mit 200 % Zoom an, hell und dunkel.
  `exp:react:parity --screens=<Verzeichnis>` erstellt genau diese Screenshots beider Designs.
- Automatisch: Lassen Sie axe oder Lighthouse über die React-Seite und die PHP-Seite (Anfrage-Header
  `X-Exp-SSR: off`) laufen und vergleichen Sie; die React-Seite sollte nichts melden, was die PHP-Seite nicht meldet.

## Verwandte Seiten

- [Besuch ohne JavaScript](besuch-ohne-javascript.md)
- [Dunkelmodus und Farbmodi](dunkelmodus-und-farbmodi.md)
