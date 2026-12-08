# Zustand und Überwachung

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Der SSR-Dienst von `react_media` meldet seinen Zustand unter einer Adresse, schreibt pro Anfrage eine JSON-Zeile und
kennzeichnet jede Antwort mit Headern, die sagen, wer sie erzeugt hat. Diese Seite zeigt, was Sie beobachten sollten,
wie Sie die Zahlen lesen und wie die drei Betriebsarten des Dienstes (vcc, Velocity, systemd) ihn am Laufen halten.

## Der Health-Endpunkt

```bash
curl -s http://127.0.0.1:7390/_ssr/health
curl -s http://127.0.0.1:7390/react/_ssr/health      # dieselbe Antwort unterhalb des Präfixes
```

Die Antwort ist JSON mit `Cache-Control: no-store`:

| Feld | Bedeutung |
|---|---|
| `status` | `ok`, solange der Prozess Anfragen bedient |
| `version` | die in `server.ts` einkompilierte Versionszeichenkette |
| `siteaccess`, `prefix` | `EXP_SSR_SITEACCESS` und das normalisierte `EXP_SSR_PATH_PREFIX` |
| `client` | `true`, wenn das Manifest des Browser-Bundles (`dist/client/.vite/manifest.json`) gefunden wurde; `false` heißt: Seiten werden gerendert, aber nie hydriert |
| `cached` | Seiten im Seitencache (höchstens 2000) |
| `apiCache` | `null` bei `EXP_SSR_API_CACHE=off`; sonst `store` (memory oder valkey), `ttl`, `entries`, `hits`, `misses`, `bypassed`, `stored`, `storeErrors` |
| `webhook` | `true`, wenn `EXP_SSR_WEBHOOK_SECRET` gesetzt ist, sodass `POST /_ssr/webhook` leert |
| `rendered`, `passed`, `errors` | Zähler seit `started`: von React beantwortete Seiten, an PHP abgegebene Anfragen, fehlgeschlagene Renderings |
| `started` | ISO-Zeitpunkt des Starts |

Ein nützlicher Einzeiler für ein Dashboard oder ein Prüfskript:

```bash
curl -s http://127.0.0.1:7390/_ssr/health | jq '{client, cached, rendered, passed, errors, hits: .apiCache.hits, storeErrors: .apiCache.storeErrors}'
```

## So sieht ein gesunder Dienst aus

- `client` ist `true`. Wenn nicht, ist der Build unvollständig: neu bauen (`npm run build`) oder das vorgebaute Paket
  erneut installieren.
- `errors` wächst langsam oder gar nicht. Ein stetiger Anstieg bedeutet fehlschlagende Renderings: Lesen Sie die
  `render-failed`-Zeilen des Protokolls.
- `passed` wächst mit den Seiten, die React noch nicht zeichnet; das ist normal. Mit
  [Warum antwortete PHP?](warum-php-antwortete.md) sehen Sie, welche Seiten es sind und warum.
- `apiCache.storeErrors` bleibt mit Valkey bei 0. Fehler dort lassen nie eine Seite scheitern (der Cache antwortet
  innerhalb einer halben Sekunde mit „nicht im Cache“), aber jede Seite geht dann an die API.
- `webhook` ist `true` auf einer Site, die sich auf die Leerungen des Kernels verlässt.

## Prüfen von außen

Die Antwort-Header jeder Seite sagen, welche Seite geantwortet hat, ohne Zugang zum Knoten:

```bash
curl -sI https://www.example.com/react/ | grep -iE '^(x-exp-render|x-exp-ssr-cache|x-request-id)'
# X-Exp-Render: react-ssr
# X-Exp-SSR-Cache: HIT
```

`X-Exp-Render: php-fallback` bedeutet, dass PHP media geantwortet hat (der Rückfall der Front). Ein Monitor, der auf
der Startseite `react-ssr` erwartet, erkennt einen gestoppten Dienst, eine fehlerhafte Route und ein fehlendes Bundle
mit einer einzigen Prüfung.

## Wer den Dienst neu startet

| Betrieb | Zustandsprüfung | Neustart |
|---|---|---|
| vcc (`vcc-node@<site>.service`) | `vcc check` fragt alle 30 s `GET /_ssr/health`; mit `--heal` wird ein Dienst, der nicht mit 200 antwortet und `node_start_grace` (30 s) überschritten hat, neu gestartet | `vcc node restart <site>` wartet, bis der Health-Endpunkt 200 meldet |
| Velocity-Modul `node` | keine eigene; die Front fällt für jede Anfrage auf PHP zurück, solange der Dienst steht | der eigene Supervisor des Dienstes (systemd) |
| systemd (`exp-react-ssr@<user>.service`) | keine; ergänzen Sie einen Timer oder Ihr Monitoring | `Restart=always`, `RestartSec=2` |

Besucher warten nie auf einen gestoppten Dienst: Die Front gibt jede Anfrage an PHP, sobald die Verbindung abgelehnt
wird.

## Protokolle auf einen Blick

```bash
journalctl -u exp-react-ssr@<site user> -n 50 --no-pager     # systemd, ohne EXP_SSR_LOG
journalctl -u vcc-node@<site> -n 50 --no-pager               # vcc
tail -f /var/log/exp-react-ssr/example.log                   # mit EXP_SSR_LOG
```

Das Zeilenformat und jedes Ereignis stehen in [Das Dienstprotokoll](protokolle.md) und
[Referenz: Protokollereignisse](referenz-protokollereignisse.md).

## Sinnvolle Alarme

1. Die Startseite antwortet länger als ein paar Minuten mit `php-fallback`.
2. `errors` steigt um mehr als eine Handvoll pro Minute.
3. `client` ist nach einer Auslieferung `false`.
4. `apiCache.storeErrors` steigt (Valkey nicht erreichbar).
5. `webhook` ist `false` auf einer Site, die den Webhook registriert hat (das Geheimnis fehlt in der Umgebung).

## Siehe auch

- [Das Dienstprotokoll](protokolle.md)
- [Referenz: Dienst-Endpunkte](referenz-dienst-endpunkte.md)
- [Fehlersuche: Symptome und Lösungen](fehlersuche.md)
- [Leistung optimieren](leistung-optimieren.md)
- [Headless-Betrieb](../betrieb.md)
