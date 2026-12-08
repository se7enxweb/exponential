# Referenz: Dienst-Endpunkte

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Neben Seiten beantwortet der SSR-Dienst eine Handvoll fester Adressen: Health, Purge, den Webhook des Kernels und sein
eigenes Browser-Bundle. Diese Seite nennt jede mit Methode, Antworten und wer sie erreichen darf. Der Dienst lauscht
auf Loopback; alle Adressen sind deshalb nur vom Host aus erreichbar, sofern die Front sie nicht weiterleitet.

| Methode und Pfad | Von der Front weitergeleitet | Zweck |
|---|---|---|
| `GET /_ssr/health`, `GET <prefix>/_ssr/health` | nein (Monitore rufen ihn auf dem Knoten auf) | Zustand und Zähler |
| `POST /_ssr/purge` | nie | beide Caches nach Cache-Tag leeren |
| `POST /_ssr/webhook`, `POST <prefix>/_ssr/webhook` | nur wenn der Cronjob des Kernels auf einem anderen Host läuft | der signierte Webhook des Kernels |
| `GET <prefix>/_ssr/assets/*` | ja | das Browser-Bundle |
| jedes andere `GET`/`HEAD` unterhalb des Präfixes | ja | Seiten |

## GET /_ssr/health

```bash
curl -s http://127.0.0.1:7390/_ssr/health
```

```json
{"status":"ok","version":"0.0.1.0","siteaccess":"react","prefix":"/react","client":true,"cached":214,
 "apiCache":{"store":"valkey","ttl":3600,"entries":1840,"hits":15233,"misses":2210,"bypassed":0,"stored":2190,"storeErrors":0},
 "webhook":true,"started":"2026-12-08T09:00:00.000Z","rendered":18422,"passed":3311,"errors":2}
```

Immer `200` mit `Cache-Control: no-store`, solange der Prozess läuft. Das Feld `version` ist die in `server.ts`
einkompilierte Konstante, nicht die Release-Nummer der Erweiterung; die steht in `ezinfo.php`. Felder:
[Zustand und Überwachung](zustand-und-ueberwachung.md).

## POST /_ssr/purge

```bash
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{"tags":["c312"]}'
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'       # everything
```

- Inhalt: `{"tags": [...]}`; kein Inhalt, eine leere Liste, ungültiges JSON oder das Tag `ez-all` leeren alles.
- Reihenfolge: zuerst die API-Antworten mit einem der Tags (in Valkey auf jedem Knoten, der es teilt), dann werden die
  Seiten, die eines zeigten, als veraltet markiert, dann beginnt eine Aufwärmrunde. Suchseiten werden bei jedem Leeren
  geleert.
- Antwort: `200` `{"purged": <Seiten und Suchen>, "answers": <API-Antworten>}`. Ein Fehler des gemeinsamen Speichers
  wird geworfen, nachdem die Seiten markiert sind; die Anfrage endet dann mit einem `503` aus dem Sicherheitsnetz.
- Nur unter `/_ssr/purge` erreichbar, nicht unterhalb des Präfixes, und ohne Authentifizierung: leiten Sie ihn nie von
  einer öffentlichen Front weiter.

## POST /_ssr/webhook

Der Empfänger der Webhooks des Kernels (`ssr/src/webhook.ts`). Existiert nur mit `EXP_SSR_WEBHOOK_SECRET`.

| Antwort | Wann |
|---|---|
| `204` | eine gültige Zustellung verarbeitet: ihre `purgeTags` geleert (auch der signierte Test-Ping) |
| `200 duplicate` | eine bereits verarbeitete Zustellung |
| `401` und ähnliche, mit dem Grund | falsche Signatur oder falscher Zeitstempel |
| `413 body too large` | mehr als 1 MiB (`MAX_WEBHOOK_BODY`) |
| `500 purge failed` | das Leeren scheiterte (Valkey); Exponential wiederholt die Zustellung |
| `404 no webhook secret (EXP_SSR_WEBHOOK_SECRET)` | kein Geheimnis konfiguriert |

Registrieren und testen Sie ihn auf der Installation:

```bash
./console exp:graphql:webhooks --add=react_ssr --url=http://127.0.0.1:7390/_ssr/webhook \
    --events=publish,update,trash,delete,move,hide,reveal,clear,layout.publish --apply
./console exp:graphql:webhooks --test=react_ssr --apply
```

## GET <prefix>/_ssr/assets/*

Die Dateien von `dist/client/assets/` (das Bundle und seine Chunks, mit Inhalts-Hash im Namen).
`Cache-Control: public, max-age=31536000, immutable`; `text/javascript`, `text/css` oder `application/json`
(Source Maps). Alles außerhalb von `assets/` oder ein Pfad, der den Ordner verlässt, antwortet `404 not found`. Die
Front muss diesen Pfad an den Dienst leiten, obwohl er auf `.js` endet: vcc und das Velocity-Modul `node` tun das für
`<prefix>_ssr/`.

## Seiten

Jedes andere `GET` oder `HEAD`: eine gerenderte Seite (`200`, der Status einer Fehlerseite oder `302`) oder eine
Ablehnung (`501`/`503`). Header: [Referenz: HTTP-Header](referenz-http-header.md).

## Siehe auch

- [Zustand und Überwachung](zustand-und-ueberwachung.md)
- [Leeren mit den Webhooks des Kernels](leeren-und-webhooks.md)
- [Referenz: HTTP-Header](referenz-http-header.md)
- [Sicherheitsmodell](sicherheitsmodell.md)
