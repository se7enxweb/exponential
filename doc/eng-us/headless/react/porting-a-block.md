# Porting an Exponential Layouts block

> Exponential React · developer and operations guide · [All pages](README.md)

A page whose layout holds a block `react_media` does not draw goes to PHP media as a whole. Porting the block brings
every page that uses it to React at once. The work is always the same: find the block, read media's template, make
sure the data is there, write the component, switch it on, prove parity.

## 1. Find the block that stops a page

```bash
curl -sI http://127.0.0.1:7390/react/fitness | grep -i x-exp-ssr-reason
# X-Exp-SSR-Reason: block not ported: gallery/grid_gallery
```

The log line of the request carries the same reason (`"pass":"block not ported: ..."`). To see how many pages a
block holds back, fetch a list of addresses through the front and, for every one not answered by `react-ssr`, ask
the service on the node for its reason; group the reasons and count them. The block with the most pages is the next
one to port.

## 2. Read media's template

The block templates are in `extension/sevenx_themes_media/design/media/templates/explayouts/block/`:
`list/*.tpl`, `gallery/*.tpl`, `title.tpl`, `button.tpl` and so on. Note:

- the wrapper classes, built by `block.tpl` (`blockClassName()` in `ssr/src/lib.ts` already writes them);
- the parameters it reads; `param(block.parameters, '<name>')` gives `''` for a missing one, as the template
  language does, and `truthy()` treats `''`, `'0'` and `'false'` as false;
- the item view it includes for each item (see [Item views](item-views.md)).

## 3. Make sure the data is there

Block data comes from `fetchLayout()` of `@exponentialcms/layouts`. Parameters are strings, items are `Item`, child
blocks are `BlockData[]`, and `total` is `LayoutBlock.totalCount` when the kernel gives it. A field the item view
needs goes into `ITEM_SELECTION`.

## 4. Write the component

In `ssr/src/explayouts/Layout.tsx`, next to `Grid`, `GridFeatured` and `SushiBar`. For a new view type of `list`, call
it from `List`; for a new definition, add a `case` to `BlockBody`:

```tsx
function BlockBody({ block, ctx }: { block: BlockData; ctx: Ctx }): ReactElement | null {
  switch (block.definition) {
    case 'list':
      return <List block={block} ctx={ctx} />;
    case 'gallery':
      return <SushiBar block={block} />;
    // ...
  }
}
```

Rules that keep parity:

- the same elements, classes and attribute values as media's template, in the same order;
- no browser state while rendering: a slider writes media's plain Swiper markup on the server and gets its state in
  `useEffect` after hydration, as `SushiBar` does;
- behavior that media's scripts add (a slider, Load more) is written in React and must produce the same DOM after
  the same clicks ([Interactive parts](interactive-parts.md)).

## 5. Switch it on

Add the definition or the view type to `RENDERED_BLOCKS` in `ssr/src/lib.ts`:

```ts
const RENDERED_BLOCKS: Record<string, readonly string[] | null> = {
  tpl_block: null, title: null, rich_text: null, column: null, two_columns: null, full_view: null, button: null,
  list: ['', 'list', 'grid', 'grid_featured', 'mini'],
  gallery: ['sushi_bar'],
};
```

`null` means every view type. Until the entry is there, `unportedBlock()` keeps declining the page, so a half-finished
component never reaches a visitor.

## 6. Build, test, compare

```bash
cd ssr && npm run typecheck && npm test && npm run build
./console exp:react:parity --url=https://www.example.com/react/fitness --ssr=http://127.0.0.1:7399 --min=99
```

Compare several pages that use the block with different parameters: with and without a container, with a background
color, paged and not paged. A paged block is also clicked through ([Interactive parts](interactive-parts.md)).

## 7. Deploy

Put the new build on every node, restart the service and purge, so pages cached as PHP decisions are rendered again:

```bash
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'
```

## See also

- [Block reference](block-reference.md)
- [Item views and ITEM_SELECTION](item-views.md)
- [The parity gate](parity-gate.md)
- [Layouts (kernel API)](../layouts.md)
