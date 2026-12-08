---
title: Besuch ohne JavaScript
audience: user, editor, non-technical
category: getting-started
order: 5
summary: Was auf einer React-Seite funktioniert, wenn JavaScript aus ist oder fehlschlägt - Inhalte, Menüs, Links, Formulare und Suche - und die wenigen Dinge, die ein Skript brauchen, etwa der Farbmodus-Schalter und das Cookie-Banner.
keywords: ohne JavaScript, kein JavaScript, noscript, JavaScript aus, Screenreader, Textbrowser, Progressive Enhancement, Hydration, Formulare, Menüs, Cookie-Banner
type: help
---
# Besuch ohne JavaScript

Jede React-Seite wird vollständig auf dem Server gerendert. Der Browser erhält fertiges HTML, und das Skript, das
danach kommt, ergänzt nur Verhalten. Ein Besucher, dessen JavaScript aus, blockiert oder fehlgeschlagen ist, erhält
trotzdem die ganze Website.

## Was ohne Skript funktioniert

| Teil | Ohne JavaScript |
|---|---|
| Texte, Bilder, Layouts und Blöcke | vollständig |
| Hauptmenü, Fußzeile, Brotkrümelpfad, Links | normale Links, alle funktionieren |
| Formulare (Kontakt, Suche, Passwort vergessen, Warenkorb) | normale Formularsendungen an den Kernel, mit seinen eigenen Antworten |
| Suche | das Suchformular wird gesendet, die Ergebnisseite ist eine normale Seite |
| Sprache und Adressen | dieselben wie mit JavaScript |

## Was ein Skript braucht

- **Der Farbmodus-Schalter** wechselt per Skript zwischen hell, dunkel, dunkler und System. Ohne Skript folgt die
  Seite der Einstellung Ihres Systems oder dem Modus, den Sie früher auf dieser Site gewählt haben (er steht in einem
  Cookie).
- **Das Cookie-Banner** ist auf dem Server verborgen und wird per Skript gezeigt, wie im Media-Design: Ohne Skript
  wird nichts gespeichert, also gibt es auch nichts zuzustimmen.
- **Suchvorschläge** beim Tippen, der Link **Mehr laden** langer Listen (ohne Skript ein normaler Link zur nächsten
  Seite) und das Wischen im Galerie-Slider.
- **Die Bearbeitung direkt auf der Seite** für angemeldete Redakteure.

## Suchmaschinen und Lesewerkzeuge

Weil das HTML vollständig ist, sehen Suchmaschinen und Lesewerkzeuge (Screenreader, Lesemodi, Textbrowser) die ganze
Seite, ohne auf ein Skript zu warten.

## Verwandte Seiten

- [Barrierefreiheit](barrierefreiheit.md)
- [Dunkelmodus und Farbmodi](dunkelmodus-und-farbmodi.md)
