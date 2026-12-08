# Mehr laden: seitenweise Layout-Sammlungen

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Ein Listenblock von Exponential Layouts kann seitenweise sein (`paged_collections:enabled`): Die Seite zeigt die
ersten Einträge und einen Link „Load more“, der die nächsten Seiten anhängt. In media ist das `ajax-load-more.js`, in
`react_media` die Komponente `LoadMore` (`ssr/src/explayouts/LoadMore.tsx`). Sie fragt denselben öffentlichen
Endpunkt von explayouts und hängt dasselbe Markup an. Diese Seite erklärt das Markup, den Endpunkt und die Summen, auf
die er sich stützt.

## Was der Server darstellt

`Paged` in `ssr/src/explayouts/Layout.tsx` umhüllt einen seitenweisen Block so, wie `block/list/list.tpl` und
`grid.tpl` von media es tun:

```tsx
<div className="ajax-collection">
  {inner}   {/* die Einträge, in <div className="ajax-container">, außer der Block hat eine Zeilenklasse */}
  <LoadMore totalPages={pages} type={param(block.parameters, 'paged_collections:type')} blockId={String(block.id)}
            nodeId={String(ctx.page.node.locationId)} url={siteHref(ctx.page.prefix, '/ezjscore/call/expajaxloadmore::loadMore')} />
</div>
```

`pages` ist `totalPages(block.total, block.items.length)`: das `totalCount` der Sammlung geteilt durch die Größe der
ersten Seite, `1`, wenn es keine Summe gibt. Die Navigation ist die von media:

```html
<nav class="ajax-navigation" data-page="1" data-total-pages="3" data-type="load_more">
  <a href="#" class="ajax-load-more" data-page="2" data-block-id="412" data-node-id="144"
     data-url="/react/ezjscore/call/expajaxloadmore::loadMore" rel="nofollow noopener noreferrer">...</a>
</nav>
```

(Werte zur Veranschaulichung.) Ohne JavaScript ist der Link der von media, `href="#"`, wie auf der PHP-Seite.

## Der Endpunkt

Nach der Hydration fragt ein Klick die nächste Seite an:

```ts
export function loadMoreUrl(endpoint, blockId, page, nodeId): string {
  return `${endpoint || LOAD_MORE_ENDPOINT}::${encodeURIComponent(String(blockId))}::${encodeURIComponent(String(page))}?ContentType=json&node_id=${encodeURIComponent(String(nodeId))}`;
}
```

Der Browser fragt also zum Beispiel
`GET /react/ezjscore/call/expajaxloadmore::loadMore::412::2?ContentType=json&node_id=144` an. Das ist der
ezjscore-Aufruf `expLayoutsAjaxLoadMoreServer::loadMore` von explayouts, derselbe öffentliche Endpunkt, den das Skript
von media fragt. Die Layout-API blättert nicht durch die Einträge eines Blocks; die nächste Seite kommt deshalb als
das fertige Markup von media zurück, genau das, was die PHP-Seite anhängt.

## Was die Komponente mit der Antwort tut

| Schritt | Code | Wie in media |
|---|---|---|
| Antwort lesen | `loadMoreFragment(answer)`: `content` aus dem JSON; ein `error_text` ist ein Fehler | ja |
| Anhängen | `appendPage(nav, html)`: in `.ajax-container` (wenn `loadMoreAppendsInside()`), sonst vor der Navigation | ja |
| Der Seite Bescheid geben | löst `ajax-paging-added` (bubbelnd) an der Sammlung aus | ja |
| Weitergehen | `loadMoreNext()`: die nächste Seite, oder ausgeblendet nach der letzten oder einer leeren Antwort | ja |
| Absichern | `loadMoreAskable()`: Block-ID, Knoten-ID und eine Seite im Bereich; immer nur eine Anfrage | ja |
| Ladezustand | Klasse `ajax-loading` und `aria-busy="true"` während des Ladens | ja |

Eine Sammlung mit nur einer Seite blendet ihre Navigation aus, sobald die Komponente eingebunden ist, wie das Skript
von media.

## Voraussetzungen

- `LayoutBlock.totalCount` in der GraphQL-Layouts-Erweiterung des Kernels. Ohne das Feld schickt eine seitenweise
  **dynamische** Sammlung die Seite an PHP (`paged collection without total`).
- Der ezjscore-Endpunkt ist unter dem Siteaccess-Präfix erreichbar und wird nicht an Node geleitet: Es ist eine
  PHP-Route, und die Fronts senden nur Seitenadressen an den SSR-Dienst.
- Mit dem Request Shield ist der Endpunkt ein normales Besucher-`GET` und folgt den Besucherregeln des Shields, wie
  auf der PHP-Seite.

## Parität prüfen

Die Paritätsprüfung für diese Funktion klickt jeden sichtbaren „Load more“-Link einmal je Runde (zwei Runden) bei 375,
768 und 1440 px, hell und dunkel, auf der PHP-Seite und auf der React-Seite. Sie vergleicht je Runde die Zahl der
Einträge jeder `ajax-collection`, das lebende Body-DOM und die Bildschirmfotos. Gleiche Zahlen auf beiden Seiten (zum
Beispiel 6 auf 12, 6 auf 8, 6 auf 9) bestehen.

## Siehe auch

- [Exponential Layouts über die API](layouts-api.md)
- [Interaktive Teile nach der Hydration](interaktive-teile.md)
- [Block-Referenz](block-referenz.md)
- [Parität: Hydration und Konsole prüfen](paritaet-hydration-pruefung.md)
- [Layouts (Kernel-Referenz)](../layouts.md)
