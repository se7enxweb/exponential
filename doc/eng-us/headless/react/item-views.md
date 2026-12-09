# Item views and ITEM_SELECTION

> Exponential React · developer and operations guide · [All pages](README.md)

Lists, grids and sliders of Exponential Layouts show their items in an **item view**: media's
`content/views/<view>/<class>.tpl`. `react_media` draws the same views from one GraphQL selection, `ITEM_SELECTION`,
turned into the serializable `Item` of `ssr/src/types.ts` by `toItem()`. This page shows the chain and how to add a
field or a class.

## The chain

```text
block (definition list, itemViewType "overlay")
  -> fetchLayout(..., { items: ITEM_SELECTION, depth: 3 })     ssr/src/data.ts, @exponentialcms/layouts
  -> toBlock() -> items.map(toItem)                            ssr/src/data.ts
  -> <ItemView item={item} view={block.itemViewType} />        ssr/src/content/views.tsx
```

## The views React draws

`ItemView` dispatches on the view name, as media's `item_view_template()` does:

| View name | Component | media template |
|---|---|---|
| `overlay` | `Overlay` | `content/views/overlay/<class>.tpl` |
| `listitem`, `listitem_with_intro` | `ListItem` | `content/views/listitem/<class>.tpl` |
| `line`, `line_with_intro` | `Line` | `content/views/line/<class>.tpl` |
| `mini` | `Mini` | `content/views/mini/<class>.tpl` |
| `standard_with_intro` | `Standard` with the intro | `content/views/standard/<class>.tpl` |
| anything else, `''` | `Standard` (as `standard`) | `content/views/standard/<class>.tpl` |

Inside a view, small components mirror media's parts: `ItemImage` (`content/parts/item_image.tpl`: the teaser image
when there is one, else the image), `Authors`, `RecipeDetails`, `Info`, `Banner`, `VideoThumb`.

## ITEM_SELECTION

The selection asks, per class, only what media's item views read. Images come in four aliases with their sizes:

```ts
const IMAGE = (alias: string, name: string) =>
  `${name}: url(alias: "${alias}") ${name}W: width(alias: "${alias}") ${name}H: height(alias: "${alias}")`;
const IMAGE_FIELDS = `alt ${IMAGE('i480', 'u480')} ${IMAGE('i400', 'u400')} ${IMAGE('i320', 'u320')} ${IMAGE('i160', 'u160')}`;
```

| Class | Fields |
|---|---|
| `ng_article` | authors, image, teaser_image, teaser_intro, full_intro |
| `ng_blog_post` | authors, publish_date, image, teaser_image |
| `ng_news` | publish_date, image, teaser_image |
| `ng_recipe` | authors, preparation_time, serving_calories, teaser_intro, full_intro, image, teaser_image |
| `ng_video` | video_type, video_identifier, poster (`i480`), main_topic |
| `ng_gallery` | teaser_intro, the first image child (`i320`, `i480`) |
| `ng_banner` | link, image |
| `ng_htmlbox` | html_code |
| `image` | image |

Every item also has `classIdentifier name urlAlias location { id }`.

## Item

`toItem()` fills `Item`: `contentId`, `locationId`, `classIdentifier`, `name`, `href` (inside the siteaccess, through
`aliasHref()`), `authors`, `date` (ISO and media's text form from `formatDate()`), `image` (`i480`), `imageMini`
(`i160`), `imageLine` (`i320`, or a gallery's first image), `preparationTime`, `servingCalories`, `introHtml`,
`htmlCode`, `link`, `galleryImage`, `video`, `topic`.

## Adding a field

1. Find the field in media's item template, for example `content/views/standard/ng_article.tpl`.
2. Add it to the class's fragment in `ITEM_SELECTION`. Keep it lean: the layout query asks it for every item of every
   block, up to `depth: 3`.
3. Add the property to `Item` in `types.ts` and fill it in `toItem()`.
4. Write it in the view component with media's markup.
5. Build, then compare a page that shows the item ([Parity: the normalized DOM diff](parity-dom-diff.md)).

## Adding a class

A class without a fragment still gets the common fields, so its items render with name and link only, which rarely
matches media. Add a fragment with the fields of each of media's views for the class, and check every view the
site's blocks use for it.

## Things that differ by design, and how they were matched

- Image addresses: media writes signed on-demand alias addresses or stored variation paths; parity folds both forms,
  so only the alias and file name count.
- Video thumbnails: `VideoThumb` and `resolveVideoThumbs()` write the preview media's `video_thumbnail()` would write,
  checked with `HEAD` requests signed for the request shield.

## See also

- [Block reference](block-reference.md)
- [Porting an Exponential Layouts block](porting-a-block.md)
- [Full views](full-views.md)
- [Layouts (kernel API)](../layouts.md)
