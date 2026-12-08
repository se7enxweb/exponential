# Leistung optimieren

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Eine Seite von `react_media` wird meist aus dem Speicher beantwortet: Der SSR-Dienst hält fertiges HTML vor, liefert
eine alte Kopie aus, während er eine neue rendert, und hält die benötigten API-Antworten in einem zweiten Cache. Diese
Seite nennt jeden Hebel, die Einstellung dahinter und wie Sie die Wirkung messen.

## Zuerst messen

```bash
# Zeit bis zum ersten Byte über die Front, und welcher Cache geantwortet hat
curl -s -o /dev/null -w '%{http_code} %{time_starttransfer}\n' https://www.example.com/react/recipes
curl -sI https://www.example.com/react/recipes | grep -i '^x-exp-ssr-cache'
# der PHP-Zwilling derselben Seite zum Vergleich
curl -s -o /dev/null -w '%{http_code} %{time_starttransfer}\n' -H 'X-Exp-SSR: off' https://www.example.com/react/recipes
# die Sicht des Dienstes: "ms" und "cache" je Anfrage
tail -n 20 /var/log/exp-react-ssr/example.log
```

## Die Hebel

| Hebel | Einstellung | Standard | Wirkung |
|---|---|---|---|
| Frische einer Seite | `EXP_SSR_CACHE_TTL` | `60` s | eine jüngere Kopie antwortet mit `HIT`; ältere mit `STALE`, und ein Rendering erneuert sie |
| Warten auf das erste Rendering | `EXP_SSR_RENDER_WAIT_MS` | `3500` ms | eine Seite ohne jede Kopie wartet so lange, dann antwortet PHP, und das Rendering läuft weiter |
| Lesen des media-Kopfbereichs | `EXP_SSR_HEAD_TIMEOUT_MS` | `3000` ms | wie lange das Lesen der Stylesheet-Links dauern darf; der letzte gute Kopfbereich wird weiterverwendet |
| Antwortzeit der API | `EXP_SSR_API_TIMEOUT_MS` | `4000` ms | die längste Dauer eines API-Aufrufs |
| API-Antwortcache | `EXP_SSR_API_CACHE`, `EXP_SSR_VALKEY_URL`, `EXP_SSR_API_CACHE_TTL` | `on`, im Prozess, `3600` s mit Webhook-Geheimnis, sonst `60` s | Menüs, Site-Informationen sowie gemeinsamer Kopf- und Fußbereich werden einmal für alle Seiten geholt |
| Aufwärmen | `EXP_SSR_REWARM_SECONDS`, `EXP_SSR_FRONT_SECONDS`, `EXP_SSR_WARM` | `1800`, `60`, an | bekannte Seiten werden gerendert, bevor Besucher fragen; die Startseite jede Minute |
| Dauerhaftigkeit | `EXP_SSR_CACHE_DIR` | `var/react-ssr-cache` der Installation | ein Neustart antwortet sofort aus den letzten Kopien |

`EXP_SSR_CACHE_STALE` (600) wird gelesen, eine veraltete Kopie wird aber in jedem Alter ausgeliefert: Ein Besucher
wartet nie auf die API, wenn eine Kopie existiert.

## Rezepte

**Eine Site mit häufigen Veröffentlichungen.** Registrieren Sie den Webhook des Kernels (siehe
[Leeren mit den Webhooks des Kernels](leeren-und-webhooks.md)). Mit gesetztem `EXP_SSR_WEBHOOK_SECRET` hält der
API-Antwortcache Antworten eine Stunde, und eine Veröffentlichung erreicht die Seiten trotzdem in Sekunden.

**Mehrere Dienste oder Knoten.** Lassen Sie jeden Dienst mit eigenem Präfix auf ein gemeinsames Valkey zeigen:

```bash
EXP_SSR_VALKEY_URL=redis://127.0.0.1:6379/0
EXP_SSR_VALKEY_PREFIX=expssr:react:
```

Eine auf einem Knoten geholte Antwort ist dann auf den anderen ein Treffer, und ein Leeren entfernt sie überall.

**Eine langsame API beim Kaltstart.** Erhöhen Sie `EXP_SSR_RENDER_WAIT_MS` und `EXP_SSR_API_TIMEOUT_MS` gemeinsam
(der Paritäts-Workflow der Erweiterung nutzt auf einer frischen Installation `60000` für beide); der Besucher bekommt
PHP, wenn die Wartezeit endet, und das Rendering wird für den nächsten Besucher im Hintergrund fertig.

**Eine Testinstanz.** `EXP_SSR_WARM=off` rendert nur, was angefragt wird: kein Durchlauf, kein Startseiten-Timer.

## Grenzen, die zählen

- Speicher: Die systemd-Unit setzt `MemoryMax=512M`. Der Seitencache hält höchstens 2000 Seiten (die älteste geht
  zuerst), Suchseiten höchstens 200, der API-Cache im Prozess höchstens 5000 Antworten.
- Das Aufwärmen rendert zwei Seiten gleichzeitig und durchläuft nie Adressen unterhalb von `content/`, `tags/`,
  `user/`, `shop/`, `notification/`, `ezinfo/`, `layout/`, `search/`, `explayouts_ui_api/`, `graphql/` oder `api/`.
- Das Browser-Bundle ist ein Modul-Skript am Ende des Body; der Inline-Editor ist ein eigener Chunk, der nur mit dem
  Cookie `is_logged_in=true` geladen wird.

## Die Seite des Kernels

- Lassen Sie den eigenen Antwortcache der API an (`graphql.ini [GraphQLSettings] ResponseCache=enabled`,
  `CacheTags=enabled`).
- Der Dienst zählt gegen `RateLimitAnonymous=120` Anfragen pro Minute und Adresse, außer er hat einen öffentlichen
  Leseschlüssel (`RateLimitPublicKey=3000`); siehe [Der öffentliche Leseschlüssel](oeffentlicher-leseschluessel.md).
- Leeren Sie die Kernel-Caches mit `exp:velocity deploy` oder `php bin/php/ezcache.php`; leeren Sie danach den Dienst,
  damit die Seiten aus frischen Antworten gerendert werden: `curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'`.

## Siehe auch

- [Der Seitencache des SSR-Dienstes](seitencache.md)
- [Der API-Antwortcache](api-antwortcache.md)
- [Zustand und Überwachung](zustand-und-ueberwachung.md)
- [Referenz: Umgebungsvariablen](referenz-umgebungsvariablen.md)
- [Veraltete Seiten](veraltete-seiten.md)
