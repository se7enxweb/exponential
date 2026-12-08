# Veraltete Seiten

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Der SSR-Dienst liefert lieber eine alte Seite als eine langsame: Eine Kopie wird in jedem Alter ausgeliefert, während
ein Rendering sie im Hintergrund erneuert. Das hält die Site schnell und immer erreichbar, und es bedeutet, dass eine
Änderung einen Moment braucht, bis sie erscheint. Diese Seite erklärt, wie frisch Seiten sind, wie eine
Veröffentlichung sie erreicht und was Sie prüfen, wenn eine Seite alt bleibt.

## Wie frisch eine Seite ist

| Situation | Was der Besucher bekommt |
|---|---|
| die Kopie ist jünger als `EXP_SSR_CACHE_TTL` (60 s) | die Kopie, `X-Exp-SSR-Cache: HIT` |
| die Kopie ist älter | die Kopie, `STALE`, und ein Hintergrund-Rendering für den nächsten Besucher |
| ein Leeren hat die Kopie markiert | die Kopie, `STALE`, bis das Aufwärmen sie neu gerendert hat (zwei Seiten gleichzeitig) |
| keine Kopie | ein Rendering, `MISS`; nach `EXP_SSR_RENDER_WAIT_MS` (3,5 s) antwortet PHP, und das Rendering läuft weiter |

Kopien überstehen Neustarts: Sie werden nach `EXP_SSR_CACHE_DIR` geschrieben (standardmäßig `var/react-ssr-cache` der
Installation) und beim Start gelesen (`"restored"` in der Protokollzeile `listening`).

Unter dem Seitencache liegt der API-Antwortcache: standardmäßig 60 s, 3600 s bei gesetztem `EXP_SSR_WEBHOOK_SECRET`
(dann leert ihn der Webhook).

## Wie eine Veröffentlichung die Seiten erreicht

1. Die Redaktion veröffentlicht. Der Kernel schreibt das Ereignis mit den Cache-Tags, die es ungültig gemacht hat.
2. Der Cronjob-Teil `graphqlwebhooks` (Gruppe `frequent`) stellt es signiert an `POST /_ssr/webhook` zu.
3. Der Dienst verwirft die API-Antworten mit diesen Tags und markiert dann die Seiten, die sie zeigten.
4. Das Aufwärmen rendert die markierten Seiten neu; der nächste Besucher bekommt die neue Seite.

Ohne Webhook erscheint eine Änderung, sobald die Kopie älter als 60 s ist und eine Besucheranfrage die Erneuerung
angestoßen hat; die API-Antworten sind höchstens 60 s alt.

## Prüfungen, wenn eine Seite alt bleibt

```bash
# Is the copy old or new, and what tags did it show?
curl -sI https://www.example.com/react/recipes | grep -iE '^(x-exp-ssr-cache|x-exponential-cache-tags)'
# Does the service know the webhook?
curl -s http://127.0.0.1:7390/_ssr/health | jq '{webhook, cached, errors}'
# Did a delivery arrive, and what did it purge?
grep -E '"event":"(webhook|purge)"' /var/log/exp-react-ssr/example.log | tail
# Is the kernel delivering? (as the site's user)
./console exp:graphql:webhooks --log --limit=20
./console exp:graphql:webhooks --test=react_ssr --apply     # must answer 204
```

| Befund | Lösung |
|---|---|
| `webhook: false` | `EXP_SSR_WEBHOOK_SECRET` in die Umgebung des Dienstes eintragen, neu starten |
| gar keine `webhook`-Zeilen | den Cronjob-Teil jede Minute laufen lassen: `php runcronjobs.php -q graphqlwebhooks` |
| `webhook`-Zeilen mit `status` 401 | das Geheimnis weicht ab (erneuert?): das aktuelle eintragen, neu starten |
| `purge`-Zeilen mit `error` | Valkey nicht erreichbar; der Kernel wiederholt die Zustellung |
| lange `STALE` | Renderings scheitern: `render-failed`-Zeilen; siehe [Fehlersuche](fehlersuche.md) |
| die API selbst antwortet mit alten Daten | die Caches des Kernels: leeren, danach den Dienst leeren |

## Von Hand leeren

```bash
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{"tags":["c312"]}'   # what showed content object 312
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'                  # everything
# {"purged":42,"answers":118}
```

`ez-all` (oder kein Tag) leert alles. Jeder Knoten hat seinen eigenen Seitencache: Leeren Sie jeden Knoten, oder
registrieren Sie einen Webhook-Endpunkt je Knoten.

## Alt nur in einem Browser

Das ist der Browser, nicht der Dienst: der Service Worker von media oder der HTTP-Cache. Siehe
[Der Service Worker, Browser- und CDN-Caches](service-worker-und-browser-caches.md).

## Siehe auch

- [Leeren mit den Webhooks des Kernels](leeren-und-webhooks.md)
- [Der Seitencache des SSR-Dienstes](seitencache.md)
- [Das Dienstprotokoll](protokolle.md)
- [Cache-Tags und Invalidierung](../caching-und-invalidierung.md)
