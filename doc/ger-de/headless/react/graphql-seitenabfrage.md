# Die Seitenabfrage: loadPage() Schritt für Schritt

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

`loadPage()` in `ssr/src/data.ts` macht aus einem URL-Alias alles, was eine Inhaltsseite braucht: den Knoten mit den
Feldern seiner Klasse, die Menüs und Fußzeilen-Links, das Layout, den Brotkrümelpfad und die Cache-Tags. Diese Seite
folgt der Funktion Zeile für Zeile, damit Sie sie für eine neue Klasse erweitern oder ihre Antworten lesen können,
wenn eine Seite nicht stimmt.

## Die Abfrage

`pageQuery()` baut eine benannte Abfrage, `ReactMediaPage`, in die die Menüknoten-IDs aus `site.config.json`
eingesetzt werden:

```graphql
query ReactMediaPage($alias: String!, $siteInfo: String!, $footerLinks: String!) {
  node(urlAlias: $alias) { id name classIdentifier remoteId published location { id pathString }
    ... on ng_article { title main_topic { keyword url } tags { keyword url } authors { name urlAlias }
                       image { alt url(alias: "i1320") } full_intro { html } body { html } }
    ... on ng_category { title full_intro { html } body { html } show_children view_type grid_columns }
    ... on ng_topic { topicIntro: full_intro { html } }
    # ng_news, ng_gallery, ng_blog_post, ng_recipe ...
  }
  siteInfo: content(remoteId: $siteInfo) { ... on ng_site_info { facebook { url } twitter { url } instagram { url } linkedin { url } } }
  footerLinks: content(remoteId: $footerLinks) { mainLocation { children(classes: ["ng_menu_item"], limit: 50) { ... } } }
  m92: node(id: 92) { id name urlAlias }   # einer je Menüeintrag
}
```

- `$alias` ist der URL-Alias innerhalb des Siteaccess ohne View-Parameter (`parseRequestPath()`); `""` ist die
  Startseite.
- `$siteInfo` und `$footerLinks` sind `siteInfoRemoteId` und `footerLinksRemoteId` aus `site.config.json`.
- Jedes Klassenfragment nennt nur die Felder, die die Vollansicht von media liest. Ein Feld, das die Klasse nicht hat,
  lässt die ganze Abfrage scheitern (`Cannot query field ...`). Felder, die nur manche Installationen haben, gehören
  deshalb in `pageExtras()`.

## Die Reihenfolge der Arbeit

| Schritt | Code | Ablehnung mit |
|---|---|---|
| 1. Layout und Themen starten | `fetchLayout(...)`, `TOPICS_QUERY(homeNodeId)` | |
| 2. Auf die Seitenabfrage warten | `client.execute(pageQuery(...))` | |
| 3. Kein Knoten | `whyNoContent()` fragt `viewResolve` | eine Fehlerseite oder `no content at the address (...)` |
| 4. Zurückgehaltene Adresse | `holdAliases[alias]` | `held back: <Grund>` |
| 5. Klasse ausgeschaltet | `enabledTypes` | `switched off: <Klasse>` |
| 6. Umgeleitete Klasse | `REDIRECT_TO_ROOT` (`ng_person`) | ein 302 auf die Site-Wurzel, wie media es sendet |
| 7. Klasse ohne Komponente | `FULL_VIEWS`, `LAYOUT_PAGES` | `not ported: <Klasse>` |
| 8. Klassenergänzungen | `CHILDREN_QUERY`, `GALLERY_QUERY`, `CONTACT_FORM_QUERY` | `contact form: ...` |
| 9. Das Layout | `await layoutPromise` | `no layout for the page` |
| 10. Nicht portierte Blöcke | `layoutDeclineReason()` | `block not ported: ...` und die Sammlungsgründe |
| 11. Brotkrümel, Video-Vorschaubilder, Block-Links | `loadBreadcrumb()`, `resolveVideoThumbs()`, `resolveBlockLinks()` | |

Die Schritte 3 bis 7 laufen, bevor auf die Layout-Antwort gewartet wird. Eine Seite, die an PHP geht, kostet also
keine zusätzliche Wartezeit.

## Zusätzliche Abfragen je Klasse

```graphql
query ReactMediaChildren($alias: String!) { node(urlAlias: $alias) {
  children(limit: 12, sortField: PUBLISHED, sortOrder: DESC) { totalCount edges { node { id ... } } } } }
```

`CATEGORY_PAGE_SIZE = 12`, so wie `ng_query('subtree')` in media eine Kategorie seitenweise zeigt. Die Kinder sind
wegen des Komplexitätslimits der API eine eigene Abfrage und werden nur gelesen, wenn die Kategorie sie zeigt
(`show_children`).

`ReactMediaGallery` liest bis zu 50 `image`-Kinder nach Priorität mit `url(alias: "i1320")`;
`ReactMediaContactForm` liest `formFields(all: true)` ([Content.formFields](formularfelder-api.md)).

## pageExtras(): eine vollere Frage mit Ersatz

```ts
for (const fields of ['teaser_intro { html } sponsored_content_disclosure', 'teaser_intro { html }']) {
  try { const r = await client.execute(`query ReactMediaPageExtras($alias: String!) { node(urlAlias: $alias) { ... on ${cls} { ${fields} } } }`, { alias }); ... }
  catch { /* die nächste, kleinere Frage */ }
}
```

Das Muster für jedes optionale Feld: nach der volleren Menge fragen, auf die kleinere zurückfallen und das fehlende
Feld nie die Seite scheitern lassen.

## Felder der Einträge: ITEM_SELECTION

Layout-Blöcke listen Inhaltseinträge. `ITEM_SELECTION` enthält die Felder, die die Eintragsansichten von media lesen
(`overlay`, `standard`, `listitem`, `line`, `mini`): `classIdentifier name urlAlias location { id }` und je Klasse das
Bild in vier Aliasen mit Breite und Höhe (`i480`, `i400`, `i320`, `i160`), Intros, Autoren, Daten, Videofelder.
`toItem()` macht daraus ein `Item`; das `srcset` des Bildes wird nur geschrieben, wenn alle drei Breiten 320, 400 und
480 vorhanden sind.

## Die Antwort formen

- `toFull()` macht aus dem Knoten `FullData` (`ssr/src/types.ts`).
- Rich Text läuft durch `html()`, das `tocAnchors()` und `localizeHtml()` aufruft ([Rich Text und Links](rich-text-und-links.md)).
- `buildChrome()` macht aus Menüs und Fußzeilen-Links die Daten für Kopf- und Fußbereich.
- Die Cache-Tags jeder Antwort werden für die Seite gesammelt.

## Von Hand ausprobieren

```bash
curl -s https://www.example.com/api/graphql -H 'Content-Type: application/json' -H 'X-Siteaccess: react' \
  -d '{"query":"{ node(urlAlias: \"recipes\") { name classIdentifier ... on ng_category { show_children view_type } } }"}'
```

## Siehe auch

- [Die Inhalts-API, die der SSR-Dienst nutzt](api-ueberblick.md)
- [Exponential Layouts über die API](layouts-api.md)
- [view.resolve im SSR-Dienst](ansicht-aufloesen-in-react.md)
- [Rich Text, Links und Inhaltsverzeichnis-Anker](rich-text-und-links.md)
- [GraphQL-API-Referenz](../graphql-referenz.md)
