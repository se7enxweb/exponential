# Listenansichten und ITEM_SELECTION

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Listen, Raster und Slider von Exponential Layouts zeigen ihre Einträge in einer **Listenansicht** (Item View): dem
Template `content/views/<view>/<class>.tpl` von media. `react_media` stellt dieselben Ansichten aus einer
GraphQL-Auswahl dar, `ITEM_SELECTION`, die `toItem()` in das serialisierbare `Item` aus `ssr/src/types.ts`
umwandelt. Diese Seite zeigt die Kette und wie Sie ein Feld oder eine Klasse ergänzen.

## Die Kette

```text
block (definition list, itemViewType "overlay")
  -> fetchLayout(..., { items: ITEM_SELECTION, depth: 3 })     ssr/src/data.ts, @exponentialcms/layouts
  -> toBlock() -> items.map(toItem)                            ssr/src/data.ts
  -> <ItemView item={item} view={block.itemViewType} />        ssr/src/content/views.tsx
```

## Die Ansichten, die React darstellt

`ItemView` verteilt nach dem Namen der Ansicht, wie `item_view_template()` von media:

| Name der Ansicht | Komponente | Template von media |
|---|---|---|
| `overlay` | `Overlay` | `content/views/overlay/<class>.tpl` |
| `listitem`, `listitem_with_intro` | `ListItem` | `content/views/listitem/<class>.tpl` |
| `line`, `line_with_intro` | `Line` | `content/views/line/<class>.tpl` |
| `mini` | `Mini` | `content/views/mini/<class>.tpl` |
| `standard_with_intro` | `Standard` mit Einleitung | `content/views/standard/<class>.tpl` |
| alles andere, `''` | `Standard` (als `standard`) | `content/views/standard/<class>.tpl` |

Innerhalb einer Ansicht bilden kleine Komponenten die Teile von media nach: `ItemImage`
(`content/parts/item_image.tpl`: das Teaserbild, wenn es eines gibt, sonst das Bild), `Authors`, `RecipeDetails`,
`Info`, `Banner`, `VideoThumb`.

## ITEM_SELECTION

Die Auswahl fragt pro Klasse nur, was die Listenansichten von media lesen. Bilder kommen in vier Aliassen mit ihren
Größen:

```ts
const IMAGE = (alias: string, name: string) =>
  `${name}: url(alias: "${alias}") ${name}W: width(alias: "${alias}") ${name}H: height(alias: "${alias}")`;
const IMAGE_FIELDS = `alt ${IMAGE('i480', 'u480')} ${IMAGE('i400', 'u400')} ${IMAGE('i320', 'u320')} ${IMAGE('i160', 'u160')}`;
```

| Klasse | Felder |
|---|---|
| `ng_article` | authors, image, teaser_image, teaser_intro, full_intro |
| `ng_blog_post` | authors, publish_date, image, teaser_image |
| `ng_news` | publish_date, image, teaser_image |
| `ng_recipe` | authors, preparation_time, serving_calories, teaser_intro, full_intro, image, teaser_image |
| `ng_video` | video_type, video_identifier, poster (`i480`), main_topic |
| `ng_gallery` | teaser_intro, das erste Bild-Kind (`i320`, `i480`) |
| `ng_banner` | link, image |
| `ng_htmlbox` | html_code |
| `image` | image |

Jeder Eintrag hat außerdem `classIdentifier name urlAlias location { id }`.

## Item

`toItem()` füllt `Item`: `contentId`, `locationId`, `classIdentifier`, `name`, `href` (innerhalb des Siteaccess, über
`aliasHref()`), `authors`, `date` (ISO und die Textform von media aus `formatDate()`), `image` (`i480`), `imageMini`
(`i160`), `imageLine` (`i320` oder das erste Bild einer Galerie), `preparationTime`, `servingCalories`, `introHtml`,
`htmlCode`, `link`, `galleryImage`, `video`, `topic`.

## Ein Feld ergänzen

1. Suchen Sie das Feld im Listen-Template von media, zum Beispiel `content/views/standard/ng_article.tpl`.
2. Ergänzen Sie es im Fragment der Klasse in `ITEM_SELECTION`. Halten Sie die Auswahl schlank: Die Layout-Abfrage
   fragt sie für jeden Eintrag jedes Blocks, bis `depth: 3`.
3. Ergänzen Sie die Eigenschaft in `Item` in `types.ts` und füllen Sie sie in `toItem()`.
4. Schreiben Sie sie mit dem Markup von media in die Ansichtskomponente.
5. Bauen Sie und vergleichen Sie eine Seite, die den Eintrag zeigt
   ([Parität: der normalisierte DOM-Vergleich](paritaet-dom-vergleich.md)).

## Eine Klasse ergänzen

Eine Klasse ohne Fragment bekommt trotzdem die gemeinsamen Felder; ihre Einträge erscheinen dann nur mit Name und
Link, was selten zu media passt. Legen Sie ein Fragment mit den Feldern aller Ansichten von media für die Klasse an
und prüfen Sie jede Ansicht, die die Blöcke der Site für sie verwenden.

## Unterschiede, die bewusst angeglichen wurden

- Bildadressen: media schreibt signierte On-Demand-Alias-Adressen oder gespeicherte Variationspfade; die Parität
  faltet beide Formen zusammen, sodass nur Alias und Dateiname zählen.
- Video-Vorschaubilder: `VideoThumb` und `resolveVideoThumbs()` schreiben die Vorschau, die `video_thumbnail()` von
  media schreiben würde, geprüft mit `HEAD`-Anfragen, die für den Request Shield signiert sind.

## Siehe auch

- [Block-Referenz](block-referenz.md)
- [Einen Block von Exponential Layouts portieren](block-portieren.md)
- [Vollansichten](vollansichten.md)
- [Layouts (Kernel-API)](../layouts.md)
