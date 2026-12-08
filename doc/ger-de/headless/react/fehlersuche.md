# Fehlersuche: Symptome und Lösungen

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Die meisten Fragen zu einer Site mit `react_media` beantworten die Header einer einzigen Anfrage. Diese Seite beginnt
mit den drei Befehlen, die die meisten davon klären, und listet dann Symptome mit ihrer üblichen Ursache und der
Lösung.

## Zuerst drei Befehle

```bash
# 1. Who answered, from which cache?
curl -sI https://www.example.com/react/recipes | grep -iE '^(x-exp-render|x-exp-ssr-cache|x-request-id|cache-control)'
# 2. Why does the service decline it? (on the node, straight to the service)
curl -sI http://127.0.0.1:7390/react/recipes | grep -iE '^(x-exp-ssr|x-exp-ssr-reason)'
# 3. Is the service well?
curl -s http://127.0.0.1:7390/_ssr/health
```

## Symptome

| Symptom | Übliche Ursache | Lösung |
|---|---|---|
| Jede Seite `php-fallback`, der Dienst antwortet 501 `outside prefix` | `EXP_SSR_PATH_PREFIX` weicht vom URI-Präfix des Siteaccess ab | auf das Präfix setzen, das die Front weiterleitet (`/react`), neu starten |
| Jede Seite `php-fallback`, `curl` zum Dienst wird abgelehnt | der Dienst steht oder lauscht woanders | `systemctl status exp-react-ssr@<user>` oder `vcc node status`; `EXP_SSR_LISTEN` prüfen |
| Der Dienst startet nicht: `EXP_SSR_LISTEN: ... is not a loopback address` | eine öffentliche Adresse ohne `EXP_SSR_ALLOW_PUBLIC=1` | auf 127.0.0.1 lauschen oder die Option nur für eine private Adresse setzen |
| Der Dienst startet nicht: `EXP_SSR_SITE_URL must be the origin of the site` | ein Pfad oder angehängter Text in der URL | nur `https://www.example.com` |
| Viele Seiten `error` (503) | die API ist nicht erreichbar, langsam oder antwortet mit Fehlern | `render-failed`-Zeilen im Protokoll; die API mit `curl` und `X-Siteaccess` prüfen |
| Grund `media head unavailable: ...` | der PHP-Kopfbereich ließ sich nicht innerhalb von `EXP_SSR_HEAD_TIMEOUT_MS` lesen, und kein früherer ist gespeichert | prüfen, ob PHP Anfragen mit `X-Exp-SSR: off` für das Präfix beantwortet; den Schlüssel des Request Shield prüfen |
| Grund `render takes longer than 3500 ms` | das erste Rendering einer Seite ohne Kopie dauerte länger als `EXP_SSR_RENDER_WAIT_MS` | bei einem Kaltstart normal; der nächste Besucher bekommt React. Bei langsamer API den Wert erhöhen |
| Grund `not ported: <class>` oder `block not ported: ...` | die Seite braucht eine Komponente, die React nicht hat | erwartet; portieren oder PHP überlassen ([Einen Seitentyp portieren](portieren-ueberblick.md)) |
| Grund `switched off: <class>`, `module switched off`, `held back: ...` | Schalter in `site.config.json` | siehe [Die Schalter](schalter.md) |
| Grund `no content at the address (view.resolve unavailable)` | der Funktionsbereich `view` ist für den Siteaccess aus | `EnabledSetList[]=view` in seiner `rest.ini` ([Referenz: INI-Einstellungen](referenz-ini-einstellungen.md)) |
| Grund `no accountForms`, `session end point 404` | GraphQL ist für den Siteaccess aus, oder der Kernel ist älter als die Kontoformulare | `./console exp:graphql:enable --siteaccess=react --apply`; den Kernel aktualisieren |
| Grund `session end point 405` oder `403` | der Request Shield oder der Kernel hat den Sitzungsaufruf abgelehnt | siehe [Der Request Shield und der SSR-Dienst](request-shield-zusammenspiel.md) |
| Die Seite wird gerendert, Menüs und Farbumschalter tun nichts | das Browser-Bundle wurde nicht geladen: `client: false`, oder `<prefix>/_ssr/assets/` wird nicht an den Dienst geleitet | neu bauen; die Route der Front für `_ssr/` prüfen |
| Hydrationswarnung `react_media: hydration ...` in der Konsole | das erste Rendering im Browser weicht vom Server ab | [Hydrationsabweichungen](hydration-abweichungen.md) |
| Eine Änderung erscheint erst nach etwa einer Minute | Frische des Seitencaches (60 s) ohne Webhook | den Webhook des Kernels registrieren |
| Eine alte Seite nur in einem Browser | der Service Worker von media oder der Browser-Cache | [Der Service Worker, Browser- und CDN-Caches](service-worker-und-browser-caches.md) |
| Inline-Editor: Speichern antwortet mit 405 | die Regel `EXP-POST` des Shields | `POST <prefix>/graphql/query` erlauben |
| Nach einem Composer- oder xne-Update ist jede Seite PHP | das Update hat `ssr/dist` entfernt und nicht zurückgelegt | `./console exp:upgrade --stages=scripts` zeigt den Schritt, dann `--apply`; oder bauen |
| Der Upgrade-Schritt erscheint gar nicht | die Erweiterung ist nur über `ActiveAccessExtensions[]` eines Siteaccess aktiv | in `ActiveExtensions[]` von `settings/override/site.ini.append.php` aktivieren |

## Ein fehlschlagendes Rendering lesen

```bash
grep '"event":"render-failed"' /var/log/exp-react-ssr/example.log | tail -3
# {"time":"...","event":"render-failed","path":"recipes","error":"..."}
```

Senden Sie dann die fehlschlagende Abfrage von Hand mit dem Siteaccess-Header:

```bash
curl -s https://www.example.com/api/graphql -H 'Content-Type: application/json' -H 'X-Siteaccess: react' \
  -d '{"query":"{ node(urlAlias: \"recipes\") { name classIdentifier } }"}'
```

`Cannot query field ...` bedeutet, dass die Klasse dieses Feld in dieser Installation nicht hat: Die Abfrage dieser
Klasse muss das Feld weglassen oder eine eigene Abfrage mit Rückfall bekommen.

## Den Dienst lokal gegen die Site laufen lassen

```bash
cd ssr && npm run build
EXP_SSR_LISTEN=127.0.0.1:7399 EXP_SSR_SITE_URL=https://www.example.com EXP_SSR_PATH_PREFIX=/react \
EXP_SSR_WARM=off EXP_SSR_CACHE_DIR=var/ssr-cache-test node dist/server.js
curl -sI http://127.0.0.1:7399/react/recipes
```

Ein eigenes `EXP_SSR_CACHE_DIR` verhindert, dass der Test Kopien des echten Dienstes liest oder überschreibt.

## Siehe auch

- [Warum antwortete PHP?](warum-php-antwortete.md)
- [Veraltete Seiten](veraltete-seiten.md)
- [Referenz: Ablehnungsgründe](referenz-ablehnungsgruende.md)
- [Das Dienstprotokoll](protokolle.md)
- [FAQ](faq.md)
