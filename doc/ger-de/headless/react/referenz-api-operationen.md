# Referenz: API-Operationen und GraphQL-Felder

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Jede Operation und jedes Wurzelfeld des API-Vertrags von Exponential, das der SSR-Dienst von `react_media` aufruft:
welche Seite es braucht, von welchem Schalter es abhängt und wo es einen REST-Zwilling gibt. Der Dienst spricht
GraphQL über `@exponentialcms/client` (`/api/graphql`, Header `X-Siteaccess`); Seiten, die für eine Sitzung gezeichnet
werden, nutzen den Sitzungsendpunkt `<prefix>/graphql/query` mit dem Cookie des Besuchers.

## Wurzelfelder und Operationen

| GraphQL | Verwendet von | Für | Braucht |
|---|---|---|---|
| `node(urlAlias:)` | `loadPage()`, Galerie-, Kinder- und Kontaktformular-Abfragen (`data.ts`) | den Knoten der Seite, die Felder seiner Klasse, seinen Ort | GraphQL an |
| `node(id:)` | Menüs (`m<id>: node(id: ...)`), Themen, Knotenansichten, Blocklinks | Menüeinträge, `ng_topic`-Seiten, den Knoten von Sitemap und Tag-Wolke | GraphQL an |
| `node(remoteId:)` | Blocklinks, die eine Remote-ID nennen | den URL-Alias des Links | GraphQL an |
| `content(remoteId:)` | `chromeFields()` | die Site-Informationen (Social-Links) und den Ordner der Fußlinks | GraphQL an |
| Layout eines Ortes (`fetchLayout()` von `@exponentialcms/layouts`, `depth: 3`) | `loadPage()` | Zonen, Blöcke, Einträge; gemeinsamer Kopf- und Fußbereich über Zonenverknüpfung | `expGraphQLLayoutsExtension` |
| `LayoutBlock.totalCount` | `withBlockTotals()`, `blockTotals()` (`lib.ts`) | Seiten seitenweiser Sammlungen, der Link „Mehr laden“ | ein Kernel mit dem Feld; abgelehnte Felder werden nach fünf Minuten erneut versucht |
| `viewResolve(path:) { kind status kernelError }` | `whyNoContent()` (`data.ts`) | die Fehlerseite von media für eine Adresse ohne Inhalt | Bereich `view` |
| `searchPage(path:)` | `module/search.ts` | die Suchseite: Suchmaschine, Text, Gesamtzahl, Sortierung, Filter, Chips, Rechtschreibung, Klassengruppen, Treffer | Bereich `search` |
| `tagCloud(locationId:, sortBy: KEYWORD, limit:)` | die Knotenansicht Tag-Wolke | Tags mit `count`, `fontSize`, `keyword`, `url` | `expGraphQLTagsExtension` |
| Felder `tags` einer Klasse (`... { tags { keyword url } }`) | Vollansichten | die Tags eines Artikels oder Rezepts | `expGraphQLTagsExtension` |
| `Content.formFields(all: true)` | das Kontaktformular (`ng_contact_form`) | `identifier attributeId name datatype required collector rows value checked` | ein Kernel mit `formFields` |
| `accountForms { login { passkeyOptions rememberMe canRegister socialLogin } }` | `user/login` | eine Passkey-Challenge, ausgestellt in die Sitzung des Besuchers | Sitzungsendpunkt, `expGraphQLAccountFormsExtension` |
| `accountForms { profile { ... } }` | `user/edit`, der Kopfbereich angemeldeter Besucher auf Warenkorb und Merkliste | das Konto, sein Formular-Token und seine Menüs | Sitzungsendpunkt |
| `accountForms { register { ... } }` | `user/register` | das Entwurfskonto der Sitzung | Sitzungsendpunkt |
| `commerceBasketGet` | `shop/basket`, `shop/cart` | der Warenkorb der Sitzung | Sitzungsendpunkt, Bereich `commerce` |
| `commerceWishlistGet` | `shop/wishlist` | die Merkliste des angemeldeten Benutzers | Sitzungsendpunkt, Bereich `commerce` |

## Die REST-Zwillinge

| Operation | REST | GraphQL |
|---|---|---|
| `view.resolve` | `GET /api/content/v1/view/resolve?path=&nodeId=&viewMode=&query=` | `viewResolve` |
| `search.page` | `GET /api/content/v1/search/page?path=` | `searchPage` |

```bash
curl -s -H 'X-Siteaccess: react' 'https://www.example.com/api/content/v1/view/resolve?path=/no-such-page'
# {"path":"/no-such-page","kind":"notFound","status":404,...,"kernelError":20}
curl -s -H 'X-Siteaccess: react' 'https://www.example.com/api/content/v1/search/page?path=/(text)/smoothie'
```

## view.resolve: was der Dienst liest

| Feld | Werte | Der Dienst macht daraus |
|---|---|---|
| `kind` | `content`, `redirect`, `module`, `forbidden`, `notFound` | nur `notFound` kann eine React-Fehlerseite werden |
| `status` | 200, 301 ... 308, 403, 404 | den Status der Fehlerseite |
| `kernelError` | `20` Modul nicht gefunden, `3` nicht verfügbar, `1` Zugriff verweigert, `null` | 20 und 3: die Fehlerseite von media; 1 und `null`: PHP |

## Der Sitzungsendpunkt

`POST <siteUrl><prefix>/graphql/query` mit `Content-Type: application/json`, dem `Cookie` des Besuchers, `X-Exp-Self`,
wenn der Shield-Schlüssel existiert, `redirect: manual` und der API-Zeitgrenze. Der Kernel beantwortet
`accountForms` nur dort, nie auf `/api/graphql`, und mit `Cache-Control: private, no-store`. Ein anderer Status als 200
lehnt die Seite ab (`session end point <status>`).

## Schreibzugriffe

Der Dienst schreibt nichts. Im Browser sendet der Inline-Editor angemeldeter Benutzer GraphQL-Mutationen über
`@exponentialcms/write` an `<prefix>/graphql/query`, mit dem Sitzungscookie und `X-CSRF-Token`.

## Siehe auch

- [Ansicht auflösen](../ansicht-aufloesen.md)
- [Suche](../suche.md)
- [Konten](../konten.md)
- [Layouts](../layouts.md)
- [GraphQL-Referenz](../graphql-referenz.md)
- [Referenz: INI-Einstellungen](referenz-ini-einstellungen.md)
