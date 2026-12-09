# Der Sitzungsendpunkt <prefix>/graphql/query

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Neben `/api/graphql` hat jeder Siteaccess einen zweiten GraphQL-Endpunkt: die Modul-View `graphql/query`, erreichbar
unter `<Siteaccess-Präfix>/graphql/query` (für den React-Siteaccess `/react/graphql/query`). Er läuft mit der
Web-Sitzung der Anfrage, derselben Sitzung, die PHP-Seiten nutzen. `react_media` nutzt ihn an zwei Stellen: im
SSR-Dienst für Seiten, die von der Sitzung des Besuchers abhängen, und im Inline-Editor im Browser. Diese Seite
erklärt beides und die Regeln dazu.

## Die beiden GraphQL-Endpunkte

| | `/api/graphql` | `<prefix>/graphql/query` |
|---|---|---|
| Wer anfragt | anonym, ein API-Schlüssel, ein öffentlicher Leseschlüssel oder ein OAuth-Token | die Web-Sitzung des Cookies |
| `accountForms` | `null` | für die Sitzung beantwortet |
| Warenkorb der Web-Sitzung | nein | `commerceBasketGet`, `commerceWishlistGet` |
| Modus „nur gespeicherte Abfragen“ | gilt | gilt nicht (hier läuft der Playground unter Setup > GraphQL) |
| Caching | anonyme Antworten dürfen gecacht werden | `Cache-Control: private, no-store` |
| Richtlinie | je Operation | `graphql/query` im Siteaccess, für den Benutzer der Sitzung |

`graphql.ini [GraphQLSettings] Enabled` schaltet beide: Bei `disabled` antwortet auch der Sitzungsendpunkt
`graphql/query` mit 404.

## Aus dem SSR-Dienst, als der Besucher

Für `user/login`, `user/edit`, `user/register`, den Warenkorb und die Wunschliste sendet `loadSessionForms()` an den
Sitzungsendpunkt, **mit dem eigenen `Cookie`-Header des Besuchers**:

```ts
if (cookie !== '') headers['Cookie'] = cookie;
const endpoint = `${config.siteUrl}${config.prefix}/graphql/query`;
const self = ownRequestSignature(endpoint, 'POST');     // X-Exp-Self, wenn der Schlüssel des Request Shields existiert
if (self) headers['X-Exp-Self'] = self;
const res = await fetchImpl(endpoint, { method: 'POST', headers, body: JSON.stringify({ query: sessionFormsQuery(kind, signedIn) }),
                                        redirect: 'manual', signal: AbortSignal.timeout(config.timeoutMs) });
if (res.status !== 200) throw new NotMine(`session end point ${res.status}`);
```

- Die Kernel-Sitzung bleibt die einzige Wahrheit: Eine Passkey-Challenge wird in sie ausgestellt, das Formular-Token
  ist ihr eigenes.
- Die `Set-Cookie`-Header des Kernels gehen an den Browser weiter.
- Nichts davon wird gecacht: weder im API-Antwortcache (eine Anfrage mit `Cookie`-Header wird nie gespeichert) noch
  im Seitencache (`X-Exp-SSR-Cache: BYPASS`).
- Eine Ablehnung überlässt die Seite PHP.

## Aus dem Browser: der Inline-Editor

Ein angemeldeter Redakteur (Cookie `is_logged_in=true`) lädt den Editor-Teil des Bundles. Er schreibt Entwürfe über
die GraphQL-Mutationen von `@exponentialcms/write` an `<prefix>/graphql/query`, mit den eigenen Cookies des
Redakteurs. Jede Mutation trägt das Formular-Token der Sitzung als `X-CSRF-Token`; der Editor liest es aus dem
`<meta name="csrf-token">` der PHP-Seite, die er mit `X-Exp-SSR: off` holt. Der Kernel beantwortet den Endpunkt nur
für eine angemeldete Sitzung mit der Richtlinie `graphql/query` und führt eine Mutation nur mit dem richtigen Token aus.

## Richtlinien

| Zweck | Rolle | Richtlinie |
|---|---|---|
| Anmeldeseite aus React | Anonymous | `graphql/query`, begrenzt auf den React-Siteaccess |
| Profil, Warenkorb und Wunschliste angemeldeter Besucher | die eigenen Rollen des Besuchers | `graphql/query` |
| Inline-Bearbeitung | die Rollen des Redakteurs | `graphql/query` und `content/edit` am Knoten |

## Der Request Shield davor

Eine Site mit `exp_request_shield` prüft Besucher, bevor der Kernel sie sieht. Zwei Dinge halten den Endpunkt nutzbar:

- Die Aufrufe des SSR-Dienstes tragen `X-Exp-Self`, die Eigenanfrage-Signatur der Installation (zwei Minuten, eine
  Adresse). Der Shield lässt sie vor seinen Besucherprüfungen durch; die Regeln des Kernels gelten weiter vollständig.
- Die POSTs des Editors kommen aus dem Browser. Wo die Regeln des Shields POSTs standardmäßig ablehnen, erlauben Sie
  genau diesen Pfad, zum Beispiel:

```text
# Inline editing on react_media: signed-in sessions only (kernel policy + form token)
[EXAMPLE-REACT-EDIT] allow POST /react/graphql/query
expect POST /react/graphql/query header Origin:https://www.example.com with pass   answered
```

Ein anonymer POST erreicht dann den Kernel, der mit 403 antwortet; angemeldete Sitzungen funktionieren.

## Ausprobieren

```bash
# als anonymer Besucher (ein Cookie-Jar hält die Sitzung, die der Kernel startet)
curl -s -c jar -b jar https://www.example.com/react/graphql/query -H 'Content-Type: application/json' \
  -d '{"query":"{ accountForms { login { rememberMe canRegister } } }"}'
```

## Siehe auch

- [accountForms](kontoformulare.md)
- [Für eine Sitzung gezeichnete Seiten](sitzungsseiten.md)
- [Inline-Bearbeitung für angemeldete Redakteure](inline-bearbeitung.md)
- [Der Request Shield und der SSR-Dienst](request-shield-zusammenspiel.md)
- [Authentifizierung](../authentifizierung.md)
