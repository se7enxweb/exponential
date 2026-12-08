# search.page (searchPage): die Suchseite der Site aus der API

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Die Suchseite gehört zu den reichhaltigsten Seiten des Designs media: eine Filterleiste der Inhaltstypen,
Sortierungen, aktive Filter als Chips, „Meinten Sie“, ein Blätterbereich und die Treffer. Die Kernel-Operation
`search.page` (PR 479, verfeinert in PR 486) beantwortet diese Seite genau so, wie das Template `content/search.tpl`
sie sieht, mit derselben Suchmaschine und denselben Einstellungen. Diese Seite beschreibt die Operation und wie der
SSR-Dienst von `react_media` daraus die React-Suchseite baut.

## Die Operation

| | |
|---|---|
| Operation | `search.page` (Funktionsbereich `search`) |
| REST | `GET /api/content/v1/search/page?path=` |
| GraphQL | `searchPage(path:)` |
| Eingabe | `path`: die View-Parameter nach `content/search`, z. B. `/(text)/easter/(class)/2,16/(offset)/10`; leer für die leere Suchseite |
| Richtlinie | öffentlich; Treffer nach dem `content/read` des Lesers |
| Schalter | `rest.ini [ApiOperationSettings] EnabledSetList[]=search` im Siteaccess |

## Die Antwort (SearchPage)

| Feld | Bedeutung |
|---|---|
| `requested` | eine Suche wurde angefordert (false: die leere Seite) |
| `engine` | `kernel` (die eingebaute Suche) oder `ezfind` |
| `text`, `textShortened` | der Suchtext und ob er gekürzt wurde |
| `failed` | die Suchmaschine konnte die Suche nicht ausführen |
| `total`, `offset`, `limit` | Treffer insgesamt, Beginn der Seite, Treffer je Seite |
| `sort`, `sorts` | die geltende Sortierung (`name_asc`, `modified_desc` ...) und die angebotenen, in der Reihenfolge der Filterleiste |
| `hasFilters`, `query` | Filter sind aktiv; die Suche als View-Parameter ohne Seite (das Suffix der Blätteradressen) |
| `chips` | die aktiven Filter, je `{ type label query }` mit Link auf die Suche ohne ihn |
| `spellcheck` | „Meinten Sie“ als `{ type label query }` (ezfind), sonst null |
| `subtrees` | Knoten-IDs, auf die die Anfrage die Suche begrenzt |
| `classGroups` | `{ id name classes { id identifier name count selected } }`, der Inhaltstyp-Filter; `count` ist null mit der Kernel-Suche |
| `hits` | `{ nodeId contentId name classIdentifier className urlAlias published exposed }` |

## Die Abfrage des Dienstes

`ssr/src/module/search.ts`:

```graphql
query ReactMediaSearch($path: String!) {
  searchPage(path: $path) {
    requested engine text textShortened failed total offset limit sort sorts hasFilters query
    chips { type label query } spellcheck { type label query } subtrees
    classGroups { id name classes { id identifier name count selected } }
    hits { nodeId contentId name classIdentifier className urlAlias published exposed }
  }
}
```

`$path` stammt aus der Anfrage: `searchViewPath()` in `ssr/src/lib.ts` schreibt die View-Parameter in der Reihenfolge
der Adresse, behält die Escapes des Kernels (`~20`) und schreibt ein `/` innerhalb eines Wertes als `~2F`.

## Die Felder jeder Klasse lernen

Die Suchansicht von media zeigt je Treffer einen Intro- oder Text, ein Bild und ein Datum. Welche dieser Felder eine
Klasse hat, ist nicht öffentlich (das Schema ist angemeldeten Anfragen vorbehalten). Der Dienst lernt es deshalb, wenn
eine Klasse zum ersten Mal unter den Treffern auftaucht, mit einer kleinen Abfrage je Feld:

```ts
await client.execute(`{ node(id: ${nodeId}) { ... on ${typeName} { ${field} ${SELECTION[shape]} } } }`);
```

Geprobt werden `teaser_intro`, `full_intro`, `body` (Rich Text) sowie `teaser_image` und `image`. Die Antwort
`Cannot query field "<Feld>"` bedeutet, dass die Klasse es nicht hat. Das Ergebnis bleibt für die Lebensdauer des
Prozesses erhalten (ein gescheiterter Versuch wird beim nächsten Mal wiederholt). Danach liest eine Abfrage die Felder
aller Treffer auf einmal.

## Wann die Seite an PHP geht

`SearchDeclined` überlässt die Seite PHP media:

| Grund | Warum |
|---|---|
| `no search.page` | der Bereich ist aus, oder der Kernel ist älter als die Operation |
| `a hit of a class the content API does not serve` | ein Treffer mit `exposed: false`; seine Felder sind nicht lesbar |
| `fields of <class> unknown` | das Proben ist für eine Klasse gescheitert |
| `a hit could not be read` | die Feldabfrage hat einen Treffer verloren |
| `vimeo or dailymotion video` | media zeigt einen solchen Treffer mit einem Vorschaubild, das es beim Anbieter holt |

Auch ein Besucher mit Sitzungscookie erhält PHP: Die Treffer folgen seinen Leserechten.

## Caching

Suchseiten haben einen eigenen Cache (`searchCache` in `ssr/src/server.ts`): nur im Speicher, höchstens 200 Suchen,
frisch für `EXP_SSR_CACHE_TTL`, bei jedem Leeren geleert, nie auf die Platte geschrieben und nie aufgewärmt. Einen
Query-String an der Suchadresse übergeht der Dienst, so wie media ihn übergeht (ein alter `?SearchText=`-Link öffnet
die leere Suchseite).

## Ausprobieren

```bash
curl -s -H 'X-Siteaccess: react' 'https://www.example.com/api/content/v1/search/page?path=/(text)/recipe'
curl -sI 'https://www.example.com/react/content/search/(text)/recipe' | grep -i '^x-exp'
```

## Siehe auch

- [Die Suchseite in React](suchseite.md)
- [GraphQL und die Funktionsbereiche einschalten](funktionsbereiche-einschalten.md)
- [Modulseiten und Knotenansichten](modulseiten.md)
- [Suche (Kernel-Referenz)](../suche.md)
