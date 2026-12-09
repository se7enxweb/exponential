# Referenz: Umgebungsvariablen

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Jede Umgebungsvariable, die der SSR-Dienst von `react_media` liest, mit ihrem Standard laut Code von
`sevenx_themes_react` 0.0.1.5 und der Stelle, an der sie gelesen wird. Variablen werden einmal beim Start gelesen:
Ändern Sie eine, und starten Sie den Dienst danach neu. Mit systemd liegen sie in
`/etc/exp-react-ssr/<site user>.env`; mit vcc übergeben Sie sie mit `vcc node enable <site> --env=NAME=value,...`
(die ersten fünf Zeilen setzt vcc selbst).

## Der Dienst

| Variable | Standard | Gelesen in | Bedeutung |
|---|---|---|---|
| `EXP_SSR_LISTEN` | `127.0.0.1:7390` | `lib.ts readConfig()` | `host:port` (IPv6 als `[::1]:7390`); ein Host, der nicht Loopback ist, wird beim Start abgelehnt |
| `EXP_SSR_SITE_URL` | Pflicht | `readConfig()` | der Origin der Site, `https://www.example.com`, ohne Pfad |
| `EXP_SSR_SITEACCESS` | `react` | `readConfig()` | der Siteaccess, in dem gerendert wird, gesendet als `X-Siteaccess` |
| `EXP_SSR_PATH_PREFIX` | leer | `readConfig()` | das URI-Präfix des Siteaccess; `react`, `/react` und `/react/` bedeuten alle `/react`; leer für einen per Host erkannten Siteaccess an der Wurzel |
| `EXP_SSR_ALLOW_PUBLIC` | nicht gesetzt | `readConfig()` | `1` erlaubt ein `EXP_SSR_LISTEN`, das nicht Loopback ist (privates Netz, Container) |
| `EXP_SSR_API_URL` | die Site-URL | `readConfig()` | wo `/api/graphql` erreicht wird |
| `EXP_SSR_API_TIMEOUT_MS` | `4000` | `readConfig()` | die längste Dauer eines API- oder Sitzungsendpunkt-Aufrufs |
| `EXP_SSR_API_KEY` | keiner | `readConfig()` | ein öffentlicher Leseschlüssel, gesendet als `Authorization: Bearer ...` |
| `EXP_SSR_LOG` | Standardausgabe | `readConfig()` | eine Protokolldatei, eine JSON-Zeile je Anfrage oder Ereignis |
| `EXP_SSR_SITE_CONFIG` | `ssr/site.config.json` | `siteconfig.ts` | eine andere Datei mit Site-Einstellungen |
| `EXP_SSR_SELF_KEY_FILE` | `<installation>/var/request-shield/cache/self.key` | `selfsign.ts` | der Schlüssel des Request Shield für `X-Exp-Self` |

## Rendern und der Seitencache

| Variable | Standard | Gelesen in | Bedeutung |
|---|---|---|---|
| `EXP_SSR_CACHE_TTL` | `60` | `server.ts` | Sekunden, die eine Kopie frisch ist (`HIT`); auch die Frische von Suchseiten |
| `EXP_SSR_CACHE_STALE` | `600` | `server.ts` | wird in `STALE_MS` gelesen; eine veraltete Kopie wird in diesem Build in jedem Alter ausgeliefert |
| `EXP_SSR_RENDER_WAIT_MS` | `3500` | `server.ts` | wie lange eine Anfrage für eine Seite ohne jede Kopie auf ihr Rendering wartet; dann antwortet PHP (`render takes longer than ... ms`), und das Rendering läuft weiter |
| `EXP_SSR_HEAD_TIMEOUT_MS` | `3000` | `server.ts` | wie lange das Lesen des Kopfbereichs von media dauern darf; bei einem Fehler wird der letzte gute Kopfbereich weiterverwendet |
| `EXP_SSR_CACHE_DIR` | `<installation>/var/react-ssr-cache` | `server.ts` | wohin gute Renderings geschrieben und von wo sie beim Start gelesen werden |
| `EXP_SSR_WARM` | an | `server.ts` | `off`: kein Aufwärmen und kein Startseiten-Timer (eine Testinstanz) |
| `EXP_SSR_REWARM_SECONDS` | `1800` | `server.ts` | der Abstand der Aufwärmrunden |
| `EXP_SSR_FRONT_SECONDS` | `60` | `server.ts` | wie oft die Startseite neu gerendert wird |

## Der API-Antwortcache und das Leeren

| Variable | Standard | Gelesen in | Bedeutung |
|---|---|---|---|
| `EXP_SSR_API_CACHE` | `on` | `apicache.ts readApiCacheConfig()` | `off`, `0`, `false` oder `disabled` schickt jede Abfrage an die API |
| `EXP_SSR_VALKEY_URL` | keine: im Prozess | `readApiCacheConfig()` | `redis://`, `rediss://`, `valkey://`, `valkeys://` oder `unix:///path?db=N` |
| `EXP_SSR_VALKEY_PREFIX` | `expssr:<siteaccess>:` | `readApiCacheConfig()` | Schlüsselpräfix; jede Site bekommt ihr eigenes |
| `EXP_SSR_API_CACHE_TTL` | `3600` mit Webhook-Geheimnis, sonst `60` | `readApiCacheConfig()` | Sekunden, die eine Antwort behalten wird, sofern kein Leeren sie früher entfernt |
| `EXP_SSR_WEBHOOK_SECRET` | keines | `server.ts`, `apicache.ts` | das Signaturgeheimnis des Webhook-Endpunkts des Kernels; schaltet `POST /_ssr/webhook` ein |

## Außerhalb des Dienstes

| Variable | Gelesen von | Bedeutung |
|---|---|---|
| `EXP_SSR_NODE` | der systemd-Unit `exp-react-ssr@.service` | das Node.js-Programm (Standard `node`) |
| `EXP_SSR_ENTRY` | der systemd-Unit | das gebaute `ssr/dist/server.js` |
| `NODE_ENV` | Node.js | die Unit von vcc setzt `production` |
| `EXP_REACT_SSR_NO_NPM` | dem Installer des Site-Pakets `sevenx_multisite_react` | `1` überspringt den npm-Build bei der Installation und verwendet das vorgebaute Release-Paket |

## Eine Beispiel-Umgebungsdatei

```bash
# /etc/exp-react-ssr/example.env
EXP_SSR_NODE=/usr/bin/node
EXP_SSR_ENTRY=/var/www/example/extension/sevenx_themes_react/ssr/dist/server.js
EXP_SSR_LISTEN=127.0.0.1:7390
EXP_SSR_SITE_URL=https://www.example.com
EXP_SSR_SITEACCESS=react
EXP_SSR_PATH_PREFIX=/react
EXP_SSR_LOG=/var/log/exp-react-ssr/example.log
EXP_SSR_VALKEY_URL=redis://127.0.0.1:6379/0
EXP_SSR_WEBHOOK_SECRET=<the secret exp:graphql:webhooks showed once>
```

## Siehe auch

- [Referenz: Schlüssel von site.config.json](referenz-site-config.md)
- [Leistung optimieren](leistung-optimieren.md)
- [Den SSR-Dienst mit systemd und nginx betreiben](betrieb-mit-systemd-und-nginx.md)
- [Den SSR-Dienst mit vcc betreiben](betrieb-mit-vcc.md)
