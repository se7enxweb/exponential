# Referenz: Protokollereignisse

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Jede Art von Zeile, die der SSR-Dienst in sein Protokoll schreibt (`EXP_SSR_LOG`, sonst die Standardausgabe), mit ihren
Feldern und einem Beispiel. Jede Zeile ist ein JSON-Objekt und beginnt mit `time` (ISO 8601). Die Quelle ist
`ssr/src/server.ts`; das Ergebnis eines Webhooks stammt aus `ssr/src/webhook.ts`.

## Anfragezeilen

| Zeile | Felder | Beispiel |
|---|---|---|
| eine beantwortete Seite | `rid`, `path`, `status`, `ms`, `cache` | `{"time":"...","rid":"9f2c1a7b3d4e5f60","path":"/react/recipes","status":200,"ms":12,"cache":"HIT"}` |
| eine Fehlerseite (404 von media) | dieselben, `status` 404 | `{"time":"...","rid":"...","path":"/react/no-such-page","status":404,"ms":95,"cache":"MISS"}` |
| eine Weiterleitung | dieselben, `status` 302 | `{"time":"...","rid":"...","path":"/react/authors/jane","status":302,"ms":40,"cache":"MISS"}` |
| eine für eine Sitzung gezeichnete Seite | dieselben, `cache` `BYPASS` | `{"time":"...","rid":"...","path":"/react/user/login","status":200,"ms":180,"cache":"BYPASS"}` |
| eine abgelehnte Seite | `rid`, `path`, `status` 501, `pass` | `{"time":"...","rid":"...","path":"/react/videos","status":501,"pass":"not ported: ng_video"}` |
| ein gescheitertes Rendering | `rid`, `path`, `status` 503, `error` | `{"time":"...","rid":"...","path":"/react/recipes","status":503,"error":"..."}` |
| eine Ausnahme außerhalb der Handler | `status` 500, `error` | `{"time":"...","status":500,"error":"..."}` |

`ms` wird vom Routing bis zur Antwort gemessen. `cache` ist `HIT`, `STALE`, `MISS` oder `BYPASS`.

## Ereigniszeilen

### listening

Der Dienst ist bereit. `restored` zählt die aus `EXP_SSR_CACHE_DIR` gelesenen Seiten.

```json
{"time":"...","event":"listening","restored":214,"version":"0.0.1.0","host":"127.0.0.1","port":7390,
 "siteaccess":"react","prefix":"/react","site":"https://www.example.com","client":"assets/client-3f9a.js",
 "apiCache":"valkey 3600s","webhook":true}
```

`client` ist die Einstiegsdatei des Bundles aus dem Vite-Manifest (`null`, wenn es fehlt); `apiCache` ist
`<store> <ttl>s` oder `off`.

### warm

Eine Aufwärmrunde ist beendet: beim Start, alle `EXP_SSR_REWARM_SECONDS`, nach einem Leeren.

```json
{"time":"...","event":"warm","pages":180,"rendered":12,"cached":214,"ms":5400}
```

`pages`: betrachtete Adressen (mit der Startseite); `rendered`: davon in dieser Runde gerenderte.

### purge

```json
{"time":"...","event":"purge","tags":["c312"],"pages":7,"answers":31}
```

`tags` enthält die ersten 50 Tags; `error` kommt hinzu, wenn der gemeinsame Speicher scheiterte (das Leeren scheitert
dann, und der Kernel wiederholt einen Webhook).

### webhook

```json
{"time":"...","event":"webhook","status":204,"kind":"publish","delivery":"d-8c1f...","tags":4}
```

| Feld | Bedeutung |
|---|---|
| `status` | `204` verarbeitet, `200` doppelt, `401` und ähnliche abgelehnt, `413` zu groß, `400` mit `reason` `invalidate failed: ...`, wenn das Leeren scheiterte |
| `kind` | der Header `X-Exponential-Event`: `publish`, `update`, `trash`, `delete`, `move`, `hide`, `reveal`, `clear`, `layout.publish`, `ping` |
| `delivery` | der Header `X-Exponential-Delivery` |
| `reason` | warum abgelehnt wurde |
| `tags` | die Zahl der geleerten Tags |

### render-failed

Ein Rendering ist gescheitert. Der Besucher bekam die alte Kopie oder PHP; der Fehler wird nach 500 Zeichen
abgeschnitten.

```json
{"time":"...","event":"render-failed","path":"recipes","error":"..."}
```

`path` ist hier der URL-Alias innerhalb des Siteaccess (ohne Präfix; leer für die Startseite).

### stopping

```json
{"time":"...","event":"stopping","signal":"SIGTERM"}
```

Der Server nimmt keine Verbindungen mehr an, und der Prozess endet spätestens nach fünf Sekunden.

## Filtern

```bash
jq -c 'select(.event)' "$LOG"                      # events only
jq -c 'select(.status == 503)' "$LOG"              # failed renders
jq -r 'select(.pass) | .pass' "$LOG" | sort | uniq -c | sort -rn
```

## Siehe auch

- [Das Dienstprotokoll](protokolle.md)
- [Zustand und Überwachung](zustand-und-ueberwachung.md)
- [Referenz: Ablehnungsgründe](referenz-ablehnungsgruende.md)
