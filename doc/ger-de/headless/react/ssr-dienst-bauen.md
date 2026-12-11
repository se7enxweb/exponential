# Den SSR-Dienst bauen (ssr/dist)

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Der SSR-Dienst des Designs `react_media` liegt in `extension/sevenx_themes_react/ssr/`. Seine Quellen sind
TypeScript (strict) und React 19; Vite macht daraus einen einzigen Ordner, `ssr/dist`, der alles enthält, was der
laufende Dienst braucht. Diese Seite zeigt, wie der Build entsteht, was er enthält und wie Sie ihn vor der
Auslieferung prüfen.

## Was Sie brauchen

| Werkzeug | Version | Wozu |
|---|---|---|
| Node.js | 22 oder neuer (`"engines": {"node": ">=22"}` in `ssr/package.json`); 24 empfohlen | führt Vite, die Tests und später den Dienst aus |
| npm | das zu diesem Node.js gehörende | installiert die Abhängigkeiten, darunter die SDK-Pakete `@exponentialcms/*` von npm (`^1.0.2`, siehe [Das TypeScript SDK](../typescript-sdk.md#seitenpakete-sevenx_themes_react)) |
| Netzzugang zu npm | nur beim Bauen | der laufende Dienst braucht kein `node_modules` |

Für den Build selbst sind weder PHP noch eine Datenbank nötig.

## Die Befehle

```bash
cd extension/sevenx_themes_react/ssr
npm run deps        # npm install --no-audit --no-fund
npm run typecheck   # tsc --noEmit -p tsconfig.json
npm test            # npm run build, danach node --test test/*.test.mjs
npm run build       # erst das Browser-Bundle, dann das Server-Bundle
```

`npm run build` führt zwei Vite-Builds in dieser Reihenfolge aus:

1. `vite build --config vite.client.config.ts`: das Browser-Bundle aus `src/client.tsx` nach `dist/client/`, mit
   einem Manifest (`dist/client/.vite/manifest.json`) und Dateinamen mit Hash (`assets/[name]-[hash].js`). Der
   Ordner wird vorher geleert.
2. `vite build --config vite.server.config.ts`: die Node.js-Einstiegspunkte `server`, `lib`, `apicache`,
   `webhook`, `selfsign`, `loadmore` und `render` als ESM-Dateien (`dist/server.js`, `dist/lib.js` ...), mit
   `ssr.noExternal: true`, sodass React und das SDK mit eingebaut werden. Ziel `node22`, ohne Source Maps.

## Was in ssr/dist landet

```text
ssr/dist/
  server.js            der Dienst (node dist/server.js)
  lib.js, apicache.js, webhook.js, selfsign.js ...   die reinen Hilfsfunktionen, die auch die Tests laden
  chunks/              gemeinsamer Code der Server-Einstiegspunkte
  client/.vite/manifest.json
  client/assets/*.js   das Browser-Bundle, vom Dienst unter <prefix>/_ssr/assets/ ausgeliefert
```

Der Dienst findet seinen Browser-Einstieg beim Start über das Manifest. Fehlt es, werden Seiten zwar gerendert, aber
nie hydratisiert: `GET /_ssr/health` meldet dann `"client": false`.

## Einen Build prüfen

```bash
ls dist/server.js dist/client/.vite/manifest.json
EXP_SSR_LISTEN=127.0.0.1:7399 EXP_SSR_SITE_URL=https://www.example.com EXP_SSR_PATH_PREFIX=/react \
  EXP_SSR_WARM=off EXP_SSR_CACHE_DIR="$PWD/../../../var/tmp/ssr-cache-test" node dist/server.js &
curl -s http://127.0.0.1:7399/_ssr/health
curl -sI http://127.0.0.1:7399/react/ | grep -i '^x-exp'
```

`EXP_SSR_WARM=off` hält die Testinstanz davon ab, die Site abzulaufen, und ein eigenes `EXP_SSR_CACHE_DIR`
verhindert, dass sie die Kopien des laufenden Dienstes einliest. Beenden Sie sie danach mit `kill %1`.

## Eigener Build oder vorgebautes Paket?

| Situation | Verwenden Sie |
|---|---|
| Sie haben die Quellen geändert (ein Fork, eine neue Komponente) | `npm run build` |
| Ein Server mit Node.js, aber ohne Weg zu npm | das [vorgebaute Paket](vorgebautes-paket.md) des installierten Release |
| Ein Update über Composer oder xne | der Upgrade-Schritt stellt das Paket des Release wieder her ([Upgrade-Schritt](upgrade-schritt-ssr-paket.md)) |
| Eine neue Site aus dem Site-Paket | das Paket baut ihn bei der Installation ([Site-Paket](site-paket.md)) |

Ein eigener Build trägt keine Paketmarke (`ssr/dist/.bundle.sha256`); der Upgrade-Schritt ersetzt ihn daher nie.

## Nach dem Build

Ein neues `dist/` erreicht die Besucher erst nach einem Neustart des Dienstes (`vcc node restart <site>`,
`systemctl restart exp-react-ssr@<Site-Benutzer>` oder der Neustart Ihrer eigenen Unit). Bei
`ssr/site.config.json` ist das anders: Der Dienst liest die Datei neu, sobald sie sich ändert. Bei mehreren
Webknoten kopieren Sie dasselbe `ssr/dist` auf jeden Knoten, bevor Sie einen davon neu starten.

## Siehe auch

- [Das vorgebaute Paket und seine festgelegte SHA-256](vorgebautes-paket.md)
- [site.config.json und exp:react:config](site-konfiguration.md)
- [Den SSR-Dienst mit vcc betreiben](betrieb-mit-vcc.md)
- [Den SSR-Dienst mit systemd und nginx betreiben](betrieb-mit-systemd-und-nginx.md)
- [Checkliste für die Auslieferung](auslieferungs-checkliste.md)
