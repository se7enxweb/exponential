---
title: Den SSR-Dienst betreiben
audience: admin, hosting
category: hosting
order: 60
summary: Der Node.js-Dienst, der React-Seiten rendert - was er braucht (Node.js 22 oder neuer, das gebaute ssr/dist), die drei Wege, ihn zu betreiben (vcc, das Velocity-Modul node, systemd mit nginx), die Weiterleitungsregeln aller Wege, und die ersten Prüfungen.
keywords: SSR-Dienst, Node.js, server.js, ssr/dist, vcc, Velocity, vc, systemd, nginx, 127.0.0.1:7390, Weiterleitung, GET, HEAD, X-Accel-Redirect, @exp_ssr_php, Zustand, betreiben, starten
type: help
---
# Den SSR-Dienst betreiben

## Was er ist

Ein kleines Node.js-Programm, `extension/sevenx_themes_react/ssr/dist/server.js`. Er braucht **Node.js 22 oder
neuer** (24 empfohlen) und sonst nichts: React und das SDK sind in `dist/` gebündelt, der laufende Dienst braucht kein
`node_modules`. Er lauscht standardmäßig auf **127.0.0.1:7390** und läuft unter dem eigenen Systembenutzer der Site.

## Drei Wege, ihn zu betreiben

| Weg | Für | Seite |
|---|---|---|
| vcc-Node-Engine | Server mit Plesk und Velocity, von vcc verwaltet | [Mit vcc betreiben](mit-vcc-betreiben.md) |
| Velocity-Modul `node` | Websites, die Exponential Velocity (`vc`) ausliefert, mit dem nächsten Velocity-Release | [Mit Velocity betreiben](mit-velocity-betreiben.md) |
| systemd-Unit + nginx | jeder Linux-Server | [Mit systemd und nginx betreiben](mit-systemd-und-nginx-betreiben.md) |

## Die Weiterleitung, die alle Wege teilen

- `GET` und `HEAD` unterhalb des Präfixes des Siteaccess gehen an Node.
- Node beantwortet eine Seite, die es rendert, mit `X-Exp-Render: react-ssr`.
- Jede andere Seite lehnt Node mit Status 501, `X-Exp-SSR: pass` und `X-Accel-Redirect: @exp_ssr_php` ab; die
  Vorderseite liefert stattdessen PHP-media.
- Eine abgewiesene Verbindung, eine Zeitüberschreitung, eine 5xx-Antwort, jede andere Methode und eine Anfrage mit
  `X-Exp-SSR: off` gehen an PHP.
- Statische Dateien erreichen Node nie, außer dem eigenen Browser-Bundle des Dienstes unterhalb von `<Präfix>/_ssr/`.

## Erste Prüfungen

```bash
curl -s http://127.0.0.1:7390/_ssr/health          # {"status":"ok", ...}
curl -sI https://www.example.com/react/ | grep -i '^x-exp-render'
```

## Nach einem neuen Build oder Release

Starten Sie den Dienst neu, damit er das neue `ssr/dist` lädt: `vcc node restart <Site>` oder
`systemctl restart exp-react-ssr@<Benutzer>`. Sein Seitencache liegt auf der Platte und wird beim Start
wiederhergestellt; Besucher erhalten nach einem Neustart sofort Seiten.

## Verwandte Seiten

- [Einstellungen des SSR-Dienstes](einstellungen-des-ssr-dienstes.md)
- [Zustandsprüfung und Protokolle](zustandspruefung-und-protokolle.md)
