# Exponential Layouts über die API: Zonen, Blöcke, Summen

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Die meisten Seiten der media-Site sind mit Exponential Layouts gebaut: ein Layout mit Zonen, Blöcke in den Zonen,
Einträge in den Blöcken, und Kopf- und Fußzonen, die mit einem geteilten Layout verknüpft sind. `react_media` liest all
das über die GraphQL-Layouts-Erweiterung des Kernels mit `fetchLayout()` aus `@exponentialcms/layouts`. Diese Seite
erklärt die Anfrage, die Felder, auf die sie sich stützt, die Summen für das Blättern und die Regeln, nach denen eine
Seite an PHP geht.

## Die Anfrage

`loadPage()` startet das Layout, sobald die Adresse bekannt ist, parallel zur Seitenabfrage:

```ts
const totals = new Map<number, number>();
const layoutPromise = fetchLayout(totalsClient(client, totals), { urlAlias: alias }, { items: ITEM_SELECTION, depth: 3 });
```

- `{ urlAlias: alias }` fragt nach `layout(urlAlias:)`: dem veröffentlichten Layout, das die Regeln von Exponential
  Layouts der Seite geben. `null` heißt, keine Regel passt; die Seite geht dann an PHP (`no layout for the page`).
- `items: ITEM_SELECTION` ist die Auswahl für die `items` jedes Blocks (die Felder, die die Eintragsansichten von
  media lesen).
- `depth: 3` liest Container-Blöcke (`column`, `two_columns`) und ihre Kinder drei Ebenen tief.
- Der Operationsname ist `ExponentialLayout`.

## Felder, auf die sich der Dienst stützt

| Typ | Felder |
|---|---|
| `Layout` | `id`, `identifier`, `name`, `type` (`layout_1` ... `layout_4`), `zones` |
| `LayoutZone` | `identifier`, `linkedLayoutId`, `linkedZone`, `sourceLayoutId`, `sourceZone`, `blocks` |
| `LayoutBlock` | `id`, `uuid`, `definition`, `viewType`, `itemViewType`, `name`, `parameters { name value }`, `collectionType`, `totalCount`, `items`, `children` |

Die Referenz des Kernels listet jedes Feld: [Layouts](../layouts.md).

## Verknüpfte Zonen

Kopf und Fuß der meisten Seiten stammen aus dem geteilten Layout. Die API löst die Verknüpfung auf: Eine verknüpfte
Zone antwortet mit den Blöcken der Zone, mit der sie verknüpft ist, und `sourceLayoutId`/`sourceZone` nennen das Ende
der Verknüpfungskette. Der Dienst stellt diese Blöcke dar, als wären es die eigenen der Seite, genau wie
`explayouts/zone.tpl` von media.

## Dynamische Sammlungen (PR 466)

Die Sammlung eines Blocks ist `manual` (von einem Redakteur platzierte Einträge) oder `dynamic` (eine Abfrage). Für
`layout(urlAlias:)` läuft eine dynamische Sammlung **für diese Seite**. Eine Liste der eigenen Kinder der Seite oder
eine Liste ohne die Seite selbst liefert also dieselben Einträge wie die PHP-Seite. Genau das brauchen Landing- und
Themenseiten.

## Summen für das Blättern: LayoutBlock.totalCount

Eine seitenweise Liste (`paged_collections:enabled`) zeigt ihre Seiten und einen Link „Load more“. Sie braucht die
Gesamtzahl der Einträge: `totalCount`, „every result of a dynamic collection's query (items holds one page of them, its
limit), the items placed by hand of a manual one; null for a block without a collection“.

`fetchLayout()` fragt nicht danach. Deshalb ergänzt `totalsClient()` das Feld in der Abfrage und hält die Werte nach
Block-ID fest:

```ts
export function withBlockTotals(query: string): string {
  return query.replace(/\bcollectionType\b(?! totalCount)/g, 'collectionType totalCount');
}
```

Eine API, die das Feld ablehnt (ein älterer Kernel oder ein Knoten eines Clusters während einer Aktualisierung),
erhält die einfache Abfrage: Der Dienst fragt zweimal und kommt dann fünf Minuten ohne Summen aus (`TOTALS_RETRY_MS`).
So erreicht eine Kernel-Aktualisierung die Seiten ohne Neustart. `blockTotals()` durchläuft die Antwort (`layout`,
`zones`, `blocks`, `children`) und füllt die Zuordnung.

## Wann ein Layout die Seite an PHP schickt

`layoutDeclineReason()` in `ssr/src/lib.ts` durchläuft jeden Block in jeder Tiefe. Eine Seite wird vollständig so
gezeichnet, wie media sie zeichnet, oder gar nicht:

| Grund | Wann |
|---|---|
| `block not ported: <definition>` | eine Definition, die nicht in `RENDERED_BLOCKS` steht |
| `block not ported: <definition>/<view type>` | ein View-Typ, der für diese Definition nicht gelistet ist |
| `full view not ported` | ein `full_view`-Block auf einer Seite, deren Klasse keine React-Vollansicht hat |
| `empty dynamic collection` | eine dynamische Sammlung ohne Einträge und ohne Summe |
| `paged collection without total` | eine seitenweise dynamische Sammlung ohne `totalCount` |

`RENDERED_BLOCKS` in 0.0.1.5: `tpl_block`, `title`, `rich_text`, `column`, `two_columns`, `full_view`, `button` (alle
View-Typen), `list` (`''`, `list`, `grid`, `grid_featured`, `mini`), `gallery` (`sushi_bar`).

## Block-Links

Button-Blöcke und Titelblöcke mit `use_link` können einen Knoten per Referenz nennen
(`exp-remote-location://<Remote-ID>`, `ezlocation://<Knoten-ID>`). `resolveBlockLinks()` liest alle in einer Abfrage
aus Feldern `node(...) { urlAlias }` mit Alias und schreibt den Parameter `link:href` so, wie
`expLayoutsLinkParameter::href()` und `|ezurl` von media es tun ([Rich Text, Links und Anker](rich-text-und-links.md)).

## Ausprobieren

```bash
curl -s https://www.example.com/api/graphql -H 'Content-Type: application/json' -H 'X-Siteaccess: react' \
  -d '{"query":"{ layout(urlAlias: \"fitness\") { type zones { identifier sourceZone blocks { id definition viewType collectionType totalCount } } } }"}'
```

## Siehe auch

- [Mehr laden: seitenweise Layout-Sammlungen](mehr-laden-endpunkt.md)
- [Die Seitenabfrage](graphql-seitenabfrage.md)
- [Einen Block von Exponential Layouts portieren](block-portieren.md)
- [Block-Referenz](block-referenz.md)
- [Layouts (Kernel-Referenz)](../layouts.md)
