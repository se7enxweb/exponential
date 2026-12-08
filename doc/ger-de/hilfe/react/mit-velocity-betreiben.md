---
title: Den SSR-Dienst mit Exponential Velocity betreiben
audience: admin, hosting
category: hosting
order: 62
summary: React-Seiten über Exponential Velocity (vc) mit seinem Modul node ausliefern - im Debian-Stil aus mods-available eingeschaltet, die Option node des Hosts (upstream, prefix, timeout), wann Velocity die Anfrage selbst beantwortet, und den Dienst starten.
keywords: Velocity, vc, Modul node, mods-available, mods-enabled, node.conf, exp:velocity mod enable node, Q.webserver.hosts, upstream, prefix, timeout, Debian-Stil, Fallback, Wiederholung
type: help
---
# Den SSR-Dienst mit Exponential Velocity betreiben

Exponential Velocity (`vc`) erhält ein **Modul node**, das das URL-Präfix eines Hosts an den SSR-Dienst sendet und
dieselbe Anfrage selbst beantwortet, wann immer der Dienst nicht antworten kann oder will. Es kommt mit dem nächsten
Velocity-Release (Pull-Request se7enxweb/exponential-velocity#22); bis dahin verwenden Sie vcc oder systemd mit nginx.

## Das Modul einschalten

Im Debian-Stil, aus `mods-available` (die Moduldatei ist `node.conf`):

```bash
./console exp:velocity mod enable node
```

Setzen Sie pro Host die Option `node` (`Q.webserver.hosts.<Host>.node`):

| Schlüssel | Bedeutung |
|---|---|
| `upstream` | wo der Dienst lauscht, `127.0.0.1:7390` |
| `prefix` | die Adressen, die an Node gehen: `/react/`, oder `/` für die ganze Site |
| `timeout` | wie lange Velocity auf den Kopf der Antwort wartet, bevor es die Anfrage selbst beantwortet |

## Was an Node geht

`GET` und `HEAD` unterhalb des Präfixes, keine statische Datei, nicht `X-Exp-SSR: off`, mit `X-Forwarded-*`-Headern
und einer `X-Request-Id`.

## Wann Velocity die Anfrage selbst beantwortet

Die Anfrage wird über den normalen Weg von Velocity wiederholt, auf derselben Verbindung, wenn:

- die Verbindung abgewiesen wird oder länger als 2 Sekunden dauert;
- innerhalb von `timeout` kein Antwortkopf ankommt;
- die Antwort ein 5xx ist, `X-Exp-SSR: pass` oder `X-Accel-Redirect` trägt, oder die Verbindung vor dem Kopf schließt.

## Den Dienst starten

Das Modul leitet weiter; der Dienst selbst läuft als systemd-Dienst (die Unit-Vorlage aus
[Mit systemd und nginx betreiben](mit-systemd-und-nginx-betreiben.md)) oder unter vcc.

## Verwandte Seiten

- [Velocity ist Teil von Exponential 6.0.15](../velocity-ist-teil-von-exponential-6-0-15.md)
- [Den SSR-Dienst betreiben](den-ssr-dienst-betreiben.md)
