# Der API-Antwortcache (im Prozess oder in Valkey)
> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Der zweite Cache des SSR-Dienstes: Er behält die Antworten von GraphQL-Abfragen, sodass eine Seite, die nicht im
Seitencache liegt, größtenteils aus Antworten entsteht, die andere Seiten schon geholt haben. Diese Seite erklärt, was
gespeichert wird, die Schlüssel, die beiden Speicher und wie Sie seine Zähler lesen. Der Code ist `ssr/src/apicache.ts`.

## Wo er sitzt

`cachingFetch()` ist das `fetch` von `@exponentialcms/client`; jede Abfrage jeder Darstellung geht durch ihn:

```ts
const client = makeClient(config, apiStore ? cachingFetch({ store: apiStore, ttlSeconds: apiCache.ttlSeconds, stats: apiStats }) : undefined);
```

Eine Seite braucht zwei bis vier Abfragen. Menüs, Site-Informationen, Fußlinks und das gemeinsame Kopf- und Fußlayout
sind für jede Seite gleich; mit dem Antwortcache gehen nur der eigene Knoten und das Layout der Seite an die API.

## Was gespeichert wird

Nur anonyme, erfolgreiche, lesende Antworten. `cacheKey()` liefert keinen Schlüssel (die Anfrage geht direkt an die
API und zählt als `bypassed`) für:

- eine andere Methode als `GET` oder `POST` oder ein `POST` ohne Zeichenketten-Body (Dateien);
- eine Anfrage mit `Authorization`- oder `Cookie`-Header (ein öffentlicher Leseschlüssel, eine Sitzung);
- eine Mutation (`isMutationDocument()`).

`cacheable()` behält nur Status 200 mit `data` und ohne `errors`. Der Schlüssel ist die SHA-256 aus Methode, Adresse,
`X-Siteaccess`, `Accept-Language` und dem genauen JSON-Body (Abfrage, Variablen, Operation). Gleichzeitige Anfragen
mit demselben Schlüssel teilen sich einen API-Aufruf.

Die gespeicherte Antwort enthält ihren Body und vier Header: `Content-Type`, `X-Exponential-Cache-Tags`,
`X-GraphQL-Schema`, `X-Request-Id`. Eine Antwort aus dem Cache kommt mit `X-Exp-SSR-API-Cache: HIT` zurück.

## Die beiden Speicher

| Speicher | Wann | Geteilt |
|---|---|---|
| im Prozess (`MemoryStore`, 5000 Einträge, der älteste fällt weg) | `EXP_SSR_VALKEY_URL` nicht gesetzt | nein |
| Valkey oder Redis (`ValkeyStore`) | `EXP_SSR_VALKEY_URL` gesetzt | von jedem Dienst mit derselben Adresse und demselben Schlüsselpräfix, auf jedem Knoten |

Schlüssel in Valkey:

```text
<prefix>a:<sha-256>   die Antwort als JSON, mit Ablaufzeit (EX <ttl>)
<prefix>t:<tag>       die Menge der Antwortschlüssel mit diesem Tag, mit derselben Ablaufzeit
```

Das Präfix ist standardmäßig `expssr:<siteaccess>:`; geben Sie jeder Site ein eigenes (`EXP_SSR_VALKEY_PREFIX`).

Unterstützte Adressen: `redis://[user:password@]host[:port][/db]`, `rediss://` mit TLS, `valkey://`, `valkeys://`
und `unix:///path/to/socket?db=N`. Ist Valkey nicht erreichbar, antwortet der Speicher schnell mit "nicht im Cache",
und die Seite entsteht aus der API; ein Ausfall lässt nie eine Seite scheitern, er erscheint als `storeErrors`.

## Lebensdauer und Leerungen

| Variable | Standard |
|---|---|
| `EXP_SSR_API_CACHE` | `on` (`off`, `0`, `false`, `disabled` schalten ihn ab) |
| `EXP_SSR_API_CACHE_TTL` | `3600`, wenn `EXP_SSR_WEBHOOK_SECRET` gesetzt ist, sonst `60` |

Mit dem Webhook des Kernels entfernt jede Veröffentlichung die Antworten mit den veralteten Tags, daher ist eine lange
Lebensdauer sicher. Ohne ihn leben Antworten 60 Sekunden. Eine Leerung entfernt zuerst Antworten und markiert dann
Seiten; siehe [Leeren mit den Webhooks des Kernels](leeren-und-webhooks.md).

## Zähler

```bash
curl -s http://127.0.0.1:7390/_ssr/health
```

```json
"apiCache":{"store":"valkey","ttl":3600,"entries":412,"hits":9120,"misses":603,"bypassed":0,"stored":598,"storeErrors":0}
```

| Zähler | Bedeutung |
|---|---|
| `hits`, `misses` | Antworten aus dem Speicher, geholte Antworten |
| `bypassed` | Anfragen, die nie gespeichert werden (ein Schlüssel, ein Cookie, eine Mutation) |
| `stored` | in den Speicher geschriebene Antworten |
| `storeErrors` | der Speicher konnte nicht gelesen oder beschrieben werden |

## Der öffentliche Leseschlüssel und dieser Cache

Ein öffentlicher Leseschlüssel (`EXP_SSR_API_KEY`) wird als `Authorization: Bearer expk_...` gesendet, daher umgeht
jede Abfrage diesen Cache. Wägen Sie ab: Der Schlüssel hebt das Limit der API für den Dienst, der Cache senkt die
Zahl der Anfragen. Mit Valkey und dem Webhook hält der Cache allein den Dienst meist weit unter dem anonymen Limit.

## Siehe auch

- [Der Seitencache](seitencache.md)
- [Mehrere Webknoten](mehrere-webknoten.md)
- [Der öffentliche Leseschlüssel](oeffentlicher-leseschluessel.md)
- [Cache-Tags und Invalidierung](../caching-und-invalidierung.md)
