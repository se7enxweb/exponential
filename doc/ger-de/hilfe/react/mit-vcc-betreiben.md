---
title: Den SSR-Dienst mit vcc betreiben
audience: admin, hosting
category: hosting
order: 61
summary: Den SSR-Dienst auf einem Plesk-Server mit vcc betreiben und pflegen - vcc node enable mit Präfix, Siteaccess, Port und Einstiegsdatei, was vcc schreibt, die Weiterleitung über das nginx von Plesk mit PHP-Fallback, Neustarts und Selbstheilung.
keywords: vcc, vcc node enable, vcc node restart, vcc check, Plesk, nginx, Node-Engine, --prefix, --siteaccess, --port, --entry, Selbstheilung, Zustandsprüfung, systemd-Unit
type: help
---
# Den SSR-Dienst mit vcc betreiben

Auf einem Server, den vcc verwaltet (Plesk mit Velocity), richtet ein Befehl den Dienst für eine Site ein:

```bash
vcc node enable www.example.com --prefix=/react/ --siteaccess=react --port=7390 \
    --entry=/var/www/vhosts/<Konto>/doc/www.example.com/extension/sevenx_themes_react/ssr/dist/server.js
```

| Option | Bedeutung |
|---|---|
| `--prefix` | die Adressen, die an Node gehen: `/react/` für einen Test-Siteaccess, `/`, wenn React die ganze Site ausliefert |
| `--siteaccess` | der Siteaccess, den der Dienst rendert (`EXP_SSR_SITEACCESS`) |
| `--port` | der Loopback-Port (standardmäßig 7390; eine zweite Site auf demselben Server nimmt einen anderen, etwa 7391) |
| `--entry` | das gebaute `server.js` |

## Was vcc tut

- Es schreibt und startet eine systemd-Unit für den Dienst, unter dem eigenen Benutzer der Site.
- Es leitet das Präfix über das nginx von Plesk an Node weiter, mit dem PHP-Fallback für abgelehnte Seiten,
  Zeitüberschreitungen und Fehler.
- Es prüft regelmäßig den Zustand des Dienstes und startet ihn neu, wenn er nicht antwortet.

## Befehle für den Alltag

```bash
vcc node restart www.example.com     # nach einem neuen Build oder Release der Erweiterung
vcc check                            # Zustand der Engines der Site, einschließlich des Node-Dienstes
```

## Der Fallback

Stoppen Sie den Dienst, antwortet die Site weiter, aus PHP-media. vcc startet ihn innerhalb von Sekunden selbst wieder.

## Verwandte Seiten

- [Den SSR-Dienst betreiben](den-ssr-dienst-betreiben.md)
- [Der PHP-Fallback](der-php-fallback.md)
