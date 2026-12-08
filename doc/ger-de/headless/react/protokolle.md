# Das Dienstprotokoll

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Der SSR-Dienst schreibt pro Zeile ein JSON-Objekt: eine Zeile pro Anfrage und eine Zeile pro Ereignis (Start,
Aufwärmen, Leeren, Webhook, fehlgeschlagenes Rendering, Stopp). Das Format ist stabil und lässt sich gut mit `jq` oder
`grep` filtern, und jede Zeile einer Anfrage trägt dieselbe Anfrage-ID, die die Antwort in `X-Request-Id` sendet.

## Wohin das Protokoll geht

| Einstellung | Ziel |
|---|---|
| `EXP_SSR_LOG` nicht gesetzt | Standardausgabe: das Journal der Unit (`vcc-node@<site>`, `exp-react-ssr@<user>`) |
| `EXP_SSR_LOG=/var/log/exp-react-ssr/example.log` | an diese Datei angehängt (der Benutzer der Site muss schreiben dürfen; die systemd-Unit erlaubt `/var/log/exp-react-ssr`) |

Der Dienst rotiert die Datei nicht selbst; verwenden Sie `logrotate` mit `copytruncate` oder überlassen Sie es dem
Journal.

## Eine Anfragezeile

```json
{"time":"2026-12-08T10:00:00.000Z","rid":"9f2c1a7b3d4e5f60","path":"/react/recipes","status":200,"ms":12,"cache":"HIT"}
```

| Feld | Bedeutung |
|---|---|
| `time` | ISO 8601, vom Dienst geschrieben |
| `rid` | die Anfrage-ID: die eingehende `X-Request-Id`, sonst 16 zufällige Hexadezimalziffern |
| `path` | der Pfad der Anfrage |
| `status` | `200`, der Status einer Fehlerseite (`404`), `302` für eine Weiterleitung, `501` für eine abgelehnte Seite, `503` für ein fehlgeschlagenes Rendering |
| `ms` | Zeit vom Routing bis zur Antwort, gerundet |
| `cache` | `HIT`, `STALE`, `MISS` oder `BYPASS` für Seiten, die für eine Sitzung gezeichnet werden |
| `pass` | nur bei abgelehnten Anfragen: der Ablehnungsgrund, derselbe Text wie in `X-Exp-SSR-Reason` |
| `error` | nur in `503`-Zeilen: die Fehlermeldung des Renderings |

## Ereigniszeilen

| `event` | Felder | Wann |
|---|---|---|
| `listening` | `restored`, `version`, `host`, `port`, `siteaccess`, `prefix`, `site`, `client`, `apiCache`, `webhook` | der Dienst ist bereit; `restored` ist die Zahl der aus `EXP_SSR_CACHE_DIR` gelesenen Seiten |
| `warm` | `pages`, `rendered`, `cached`, `ms` | eine Aufwärmrunde ist beendet |
| `purge` | `tags` (die ersten 50), `pages`, `answers`, `error` | ein Leeren per Webhook oder `POST /_ssr/purge` |
| `webhook` | `status`, `kind`, `delivery`, `reason`, `tags` | ein Webhook des Kernels kam an (`kind` ist der Header `X-Exponential-Event`) |
| `render-failed` | `path`, `error` (die ersten 500 Zeichen) | ein Rendering ist fehlgeschlagen; der Besucher bekam eine alte Kopie oder PHP |
| `stopping` | `signal` | `SIGTERM` oder `SIGINT` empfangen; der Prozess endet spätestens nach fünf Sekunden |

Eine Zeile `{"status":500,"error":"..."}` ohne `rid` stammt vom letzten Sicherheitsnetz in `createServer()`: eine
Ausnahme außerhalb der normalen Fehlerbehandlung. Sie sollte nie vorkommen; melden Sie sie mit dem Fehlertext.

## Abfragen für den Alltag

```bash
LOG=/var/log/exp-react-ssr/example.log
# die am häufigsten abgelehnten Seiten mit ihrem Grund
jq -r 'select(.pass) | .pass' "$LOG" | sort | uniq -c | sort -rn | head
# langsame Antworten (Fehltreffer über einer Sekunde)
jq -c 'select(.ms and .ms > 1000)' "$LOG" | tail
# die letzten fehlgeschlagenen Renderings
grep '"event":"render-failed"' "$LOG" | tail -5
# alle Zeilen einer Anfrage
grep '"rid":"9f2c1a7b3d4e5f60"' "$LOG"
# ist der Webhook angekommen und hat er geleert?
grep -E '"event":"(webhook|purge)"' "$LOG" | tail
```

Mit systemd und ohne `EXP_SSR_LOG` lesen Sie dasselbe mit `journalctl -u exp-react-ssr@<user> -o cat | jq ...`.

## Eine Anfrage über Front und PHP verfolgen

Die nginx-Route von vcc sendet `X-Request-Id: $request_id` an den Dienst, das Velocity-Modul `node` die eigene ID der
Anfrage oder eine neue. Der Dienst verwendet diese ID in seiner Antwort und seiner Protokollzeile. Wird die Seite
abgelehnt, bedient die Front dieselbe Anfrage mit PHP; die ID verbindet so die `pass`-Zeile des Dienstes mit dem
Eintrag im Zugriffsprotokoll des Webservers.

## Siehe auch

- [Referenz: Protokollereignisse](referenz-protokollereignisse.md)
- [Zustand und Überwachung](zustand-und-ueberwachung.md)
- [Warum antwortete PHP?](warum-php-antwortete.md)
- [Fehlersuche: Symptome und Lösungen](fehlersuche.md)
