---
title: React und media vergleichen
audience: website-creator, admin, designer
category: website-creation
order: 45
summary: Eine React-Seite mit der PHP-Seite von media unter derselben Adresse vergleichen - exp:react:parity und seine Optionen (--url, --ssr, --json, --min, --screens), was die Ähnlichkeitswerte bedeuten, und der Screenshot-Vergleich hell und dunkel bei 1440 und 960 Pixeln.
keywords: vergleichen, Parität, exp:react:parity, DOM-Vergleich, Ähnlichkeit, Screenshots, --screens, --url, --ssr, --json, --min, Playwright, 1440, 960, 200 Prozent, hell, dunkel, X-Exp-SSR off
type: help
---
# React und media vergleichen

Jede Seite lässt sich unter derselben Adresse auf beide Arten ausliefern: Mit dem Anfrage-Header `X-Exp-SSR: off`
erhalten Sie die PHP-Seite von media, ohne ihn die React-Seite. Der Befehl `exp:react:parity` holt beide und
vergleicht sie.

## Seiten vergleichen

```bash
./console exp:react:parity --url=https://www.example.com/react/
./console exp:react:parity --url=https://www.example.com/react/ --url=https://www.example.com/react/recipes
```

Für jede Seite gibt er die Ähnlichkeit von **Body** und **Head** in Prozent aus, als normalisiertes DOM: Elemente,
wichtige Attribute und Text zählen; Leerraum, Reihenfolge der Attribute und die Adressform der Bild-Aliase nicht.

## Optionen

| Option | Was sie tut |
|---|---|
| `--url=<Adresse>` | eine Seite zum Vergleichen; für weitere Seiten wiederholen (mindestens eine) |
| `--ssr=<Origin>` | den SSR-Dienst direkt fragen, zum Beispiel `--ssr=http://127.0.0.1:7390` (auf dem Server) |
| `--json` | das Ergebnis als JSON, für Skripte |
| `--min=<Prozent>` | fehlschlagen, wenn eine Seite unter dieser Ähnlichkeit liegt (Standard 100) |
| `--screens=<Verzeichnis>` | den Screenshot-Vergleich hinzufügen, in diesem Verzeichnis gespeichert |

## Screenshots

`--screens` macht vier Screenshots jedes Designs: 1440 Pixel breit und 960 Pixel bei 200 % Zoom, jeweils hell und
dunkel, und meldet den Anteil der abweichenden Pixel. Er braucht Playwright auf dem Rechner. Service Worker sind
während des Laufs blockiert; er vergleicht also immer, was der Server sendet.

## Das Ergebnis lesen

- 100 % für Body und Head: Die Seite ist gleich.
- Knapp unter 100 %: meist bekannte, harmlose Unterschiede (zum Beispiel die React-Fußzeilenzeile oder die
  Reihenfolge der Tags im Head).
- Deutlich darunter: Halten Sie die Adresse bei PHP zurück ([eine Seite zurückhalten](eine-seite-bei-php-zurueckhalten.md))
  und melden Sie sie.

## Verwandte Seiten

- [React oder PHP: wer hat geantwortet?](react-oder-php-wer-hat-geantwortet.md)
