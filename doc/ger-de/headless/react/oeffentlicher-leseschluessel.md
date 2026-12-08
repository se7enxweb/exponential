# Der öffentliche Leseschlüssel

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Die GraphQL-API begrenzt anonyme Anfragen je IP-Adresse. Alle Anfragen des SSR-Dienstes kommen von einer Adresse
(127.0.0.1 oder die eigene des Knotens), sodass eine stark besuchte Site diese Grenze erreichen kann. Ein öffentlicher
Leseschlüssel gibt dem Dienst eine eigene Grenze. Diese Seite zeigt, wie Sie einen erzeugen, ihn dem Dienst geben, ihn
erneuern und gegen den API-Antwortcache abwägen.

## Die Grenzen

`settings/graphql.ini [GraphQLSettings]` des Kernels:

| Einstellung | Standard | Zählt |
|---|---|---|
| `RateLimitAnonymous` | `120` | anonyme Anfragen je IP-Adresse in `RateLimitWindow` |
| `RateLimit` | `600` | einen angemeldeten Benutzer oder einen persönlichen API-Schlüssel |
| `RateLimitPublicKey` | `3000` | einen öffentlichen Leseschlüssel: er bedient alle Besucher eines Frontends |
| `RateLimitWindow` | `60` | Sekunden |

Eine Anfrage über ihrer Grenze bekommt `429` mit `RATE_LIMITED` und `Retry-After`. Jede Antwort trägt
`X-RateLimit-Limit`, `X-RateLimit-Remaining` und `X-RateLimit-Reset`.

## Den Schlüssel erzeugen

Ein öffentlicher Leseschlüssel darf nur lesen (`graphql:read`), nur in den genannten Siteaccesses, und sein Eigentümer
ist ein Benutzer, der nur liest. Der Kernel erledigt alles mit einem Befehl (ohne `--apply` ein Probelauf):

```bash
./console exp:graphql:public-key --siteaccess=react                  # what would be made
./console exp:graphql:public-key --siteaccess=react --apply          # make it; the token is shown once
./console exp:graphql:public-key --siteaccess=react --new --days=30 --apply   # a second key, 30 days
./console exp:graphql:public-key --list
./console exp:graphql:public-key --revoke=expk_4f2a9c1d7e3b --apply
```

Der allgemeine Schlüsselbefehl kann dasselbe: `./console exp:graphql:keys --create --public ...`
(siehe [API-Schlüssel](../../anleitungen/api-schluessel.md)).

## Den Schlüssel an den Dienst geben

```bash
# /etc/exp-react-ssr/<site user>.env (systemd), or the service environment of vcc or Velocity
EXP_SSR_API_KEY=expk_...
```

Mit vcc übergeben Sie ihn einmal: `vcc node enable <site> --env=EXP_SSR_API_KEY=expk_...` (vcc behält ihn für spätere
Aufrufe). Starten Sie den Dienst danach neu. `readConfig()` in `ssr/src/lib.ts` liest die Variable, und `makeClient()`
in `ssr/src/data.ts` übergibt sie als `auth: apiKey(config.apiKey)`; `@exponentialcms/client` sendet sie als
`Authorization: Bearer expk_...`.

Halten Sie das Token aus Repositories, Images und dem Browser-Bundle heraus. „Öffentlich“ heißt, dass es nur
öffentliche Inhalte lesen darf, nicht, dass es veröffentlicht werden darf.

## Der Schlüssel und der API-Antwortcache

`cacheKey()` in `ssr/src/apicache.ts` speichert nie eine Antwort auf eine Anfrage mit `Authorization` oder `Cookie`.
Mit gesetztem `EXP_SSR_API_KEY` umgehen die Seitenabfragen deshalb den API-Antwortcache (im Prozess oder in Valkey) und
erscheinen in `GET /_ssr/health` als `bypassed`. Der Seitencache ist davon nicht betroffen.

| Wahl | Hilft bei | Kostet |
|---|---|---|
| API-Antwortcache, kein Schlüssel | weniger API-Anfragen; ein Leeren per Webhook hält ihn frisch | der Dienst zählt gegen die anonyme Grenze |
| Öffentlicher Leseschlüssel | eine eigene Grenze (standardmäßig 3000 pro Minute) | jedes Rendering fragt die API erneut |

Auf einer Site mit Webhook und Valkey hält der Antwortcache allein den Dienst meist deutlich unter der anonymen
Grenze. Sehen Sie sich die Zähler an, bevor Sie einen Schlüssel hinzufügen:

```bash
curl -s http://127.0.0.1:7390/_ssr/health | jq '.apiCache | {hits, misses, bypassed}'
```

## Erneuern

Mit `--days` erzeugte Schlüssel laufen ab. Erzeugen Sie den nächsten Schlüssel mit `--new`, bevor der alte endet,
tragen Sie ihn in die Umgebung ein, starten Sie neu und widerrufen Sie dann den alten. Installationen mit zentralen
Werkzeugen können das planen; die Schritte bleiben dieselben.

## Siehe auch

- [Der Request Shield und der SSR-Dienst](request-shield-zusammenspiel.md)
- [Sicherheitsmodell](sicherheitsmodell.md)
- [Authentifizierung](../authentifizierung.md)
- [CORS, Ratenlimits und der Request Shield](../cors-ratenlimits-und-request-shield.md)
- [Referenz: Umgebungsvariablen](referenz-umgebungsvariablen.md)
