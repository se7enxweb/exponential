---
title: Eine React-Site mit dem Seitenpaket installieren
audience: website-creator, admin, hosting
category: website-creation
order: 41
summary: Die Media-Multisite von Anfang an mit React installieren - das Seitenpaket sevenx_multisite_react wählen, was Sie brauchen (Exponential 6.0.15, Node.js 22 oder neuer für den Build), was die Installation tut, und die ersten Prüfungen danach.
keywords: installieren, Seitenpaket, sevenx_multisite_react, Installer, Einrichtungsassistent, Kickstart, exp:install, Node.js, npm, Composer, se7enxweb/sevenx-themes-react, MultiSite Installation with React media design
type: help
---
# Eine React-Site mit dem Seitenpaket installieren

Das Seitenpaket **`sevenx_multisite_react`** („MultiSite Installation with React media design“) installiert dieselben
Sites, dieselbe Struktur, dieselben Benutzer, Rollen und Demo-Inhalte wie die MultiSite-Standardinstallation
(`sevenx_multisite`), mit der öffentlichen Website von React gerendert.

## Was Sie brauchen

- Exponential 6.0.15 oder neuer mit den Erweiterungen der Multisite.
- Die Erweiterung `sevenx_themes_react` (Composer: `composer require se7enxweb/sevenx-themes-react`).
- Node.js **22 oder neuer** (24 empfohlen) auf dem Webserver, um den SSR-Dienst zu bauen und zu betreiben. Ohne
  Node.js wird die Website trotzdem installiert und vom PHP-Media-Design ausgeliefert.

## Schritte

1. Starten Sie die Installation wie gewohnt (Einrichtungsassistent, oder `exp:install` / Kickstart auf der
   Kommandozeile).
2. Wählen Sie das Seitenpaket **sevenx_multisite_react** über seinen Namen. Die Installer bieten es an wie jedes andere
   Seitenpaket; eine eigene React-Option gibt es nicht.
3. Schließen Sie die Installation ab. Am Ende baut der Installer den SSR-Dienst und gibt aus, wie er gestartet wird;
   siehe [Was der Installer tut](was-der-installer-tut.md).
4. Starten Sie den SSR-Dienst: [Den SSR-Dienst betreiben](den-ssr-dienst-betreiben.md).

## Erste Prüfungen

```bash
curl -sI https://www.example.com/ | grep -i '^x-exp-render'      # react-ssr, sobald der Dienst läuft
curl -s http://127.0.0.1:7390/_ssr/health                       # {"status":"ok", ...}
cat var/log/sevenx_themes_react-install.log                     # was der Installer getan hat
```

Bis der Dienst läuft, fehlt `X-Exp-Render` oder steht auf `php-fallback`, und die Website sieht genauso aus.

## Verwandte Seiten

- [Die Demo-Site](die-demo-site.md)
- [Siteaccesses: react, site, admin und editor](siteaccesses-react-site-admin-editor.md)
