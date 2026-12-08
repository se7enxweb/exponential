---
title: Der Node.js-Dienst läuft nicht
audience: admin, hosting
category: support
order: 94
summary: Jede Seite der React-Site zeigt php-fallback - die Website funktioniert weiter mit PHP; prüfen Sie Dienst, Weiterleitung, Node.js, Build und API, und holen Sie React zurück.
keywords: Dienst läuft nicht, Node nicht erreichbar, php-fallback überall, Verbindung abgewiesen, 502, vcc node restart, systemctl, health, ssr/dist fehlt, Node.js-Version, Port belegt, EXP_SSR_SITE_URL, GraphQL aus
type: help
---
# Der Node.js-Dienst läuft nicht

**Symptom:** Jede Seite antwortet mit `X-Exp-Render: php-fallback`. Besucher erhalten weiter die ganze Website, aus
PHP: Es eilt nicht, aber React sollte zurückkommen.

## Prüfungen, der Reihe nach

1. **Läuft er?**

   ```bash
   curl -s http://127.0.0.1:7390/_ssr/health
   systemctl status exp-react-ssr@<Site-Benutzer>        # systemd
   vcc check                                             # vcc
   ```

2. **Ist er beim Start gescheitert?** Lesen Sie seine Ausgabe: `journalctl -u exp-react-ssr@<Site-Benutzer> -n 50`
   (oder die vcc-Unit). Häufige Ursachen:
   - `ssr/dist/server.js` fehlt (ein Composer-Update ohne den Upgrade-Schritt): Führen Sie
     `./console exp:upgrade --apply` (oder xne) aus, oder bauen Sie mit `npm run deps && npm run build`.
   - Node.js älter als 22: `node --version`.
   - `EXP_SSR_SITE_URL` ist nicht gesetzt.
   - Der Port ist von einem anderen Dienst belegt: ändern Sie `EXP_SSR_LISTEN`.
3. **Wird er angesprochen?** Der Dienst antwortet, aber Seiten fallen trotzdem zurück: Prüfen Sie, dass die
   Vorderseite das Präfix an ihn sendet (die vcc-Node-Route, die Velocity-Option node oder die nginx-`location`).
4. **Rendert er?** `curl -sI http://127.0.0.1:7390/react/` antwortet mit `X-Exp-SSR-Reason: error`: Die API ist für den
   Siteaccess aus oder lehnt den Dienst ab ([die GraphQL-API](die-graphql-api-fuer-den-siteaccess.md)).

## Zurückholen

```bash
vcc node restart <Site>                           # vcc
systemctl restart exp-react-ssr@<Site-Benutzer>   # systemd
```

Der Seitencache wird beim Start von der Platte wiederhergestellt; React-Seiten sind sofort wieder da.

## Verwandte Seiten

- [Der PHP-Fallback](der-php-fallback.md)
- [Den SSR-Dienst betreiben](den-ssr-dienst-betreiben.md)
