# Einen Block von Exponential Layouts portieren

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Eine Seite, deren Layout einen Block enthält, den `react_media` nicht darstellt, geht als Ganzes an PHP media. Wenn
Sie den Block portieren, kommt jede Seite, die ihn nutzt, auf einmal zu React. Die Arbeit ist immer dieselbe: Block
finden, Template von media lesen, Daten sicherstellen, Komponente schreiben, einschalten, Parität nachweisen.

## 1. Den Block finden, der eine Seite aufhält

```bash
curl -sI http://127.0.0.1:7390/react/fitness | grep -i x-exp-ssr-reason
# X-Exp-SSR-Reason: block not ported: gallery/grid_gallery
```

Die Protokollzeile der Anfrage trägt denselben Grund (`"pass":"block not ported: ..."`). Um zu sehen, wie viele
Seiten ein Block aufhält, rufen Sie eine Liste von Adressen über das Frontend ab und fragen für jede, die nicht von
`react-ssr` beantwortet wurde, den Dienst auf dem Knoten nach dem Grund; gruppieren und zählen Sie die Gründe. Der
Block mit den meisten Seiten ist der nächste.

## 2. Das Template von media lesen

Die Block-Templates liegen in `extension/sevenx_themes_media/design/media/templates/explayouts/block/`:
`list/*.tpl`, `gallery/*.tpl`, `title.tpl`, `button.tpl` und so weiter. Notieren Sie:

- die Wrapper-Klassen, die `block.tpl` baut (`blockClassName()` in `ssr/src/lib.ts` schreibt sie bereits);
- die Parameter, die es liest; `param(block.parameters, '<name>')` liefert `''` für einen fehlenden, wie die
  Template-Sprache, und `truthy()` behandelt `''`, `'0'` und `'false'` als falsch;
- die Listenansicht, die es für jeden Eintrag einbindet (siehe [Listenansichten](listenansichten.md)).

## 3. Die Daten sicherstellen

Blockdaten kommen aus `fetchLayout()` von `@exponentialcms/layouts`. Parameter sind Strings, Einträge sind `Item`,
Kind-Blöcke sind `BlockData[]`, und `total` ist `LayoutBlock.totalCount`, wenn der Kernel ihn liefert. Ein Feld, das
die Listenansicht braucht, gehört in `ITEM_SELECTION`.

## 4. Die Komponente schreiben

In `ssr/src/explayouts/Layout.tsx`, neben `Grid`, `GridFeatured` und `SushiBar`. Einen neuen View-Typ von `list`
rufen Sie aus `List` auf; für eine neue Definition ergänzen Sie einen `case` in `BlockBody`:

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

Regeln, die die Parität halten:

- dieselben Elemente, Klassen und Attributwerte wie das Template von media, in derselben Reihenfolge;
- kein Browserzustand beim Rendern: Ein Slider schreibt auf dem Server das schlichte Swiper-Markup von media und
  bekommt seinen Zustand nach der Hydration in `useEffect`, wie `SushiBar`;
- Verhalten, das die Skripte von media hinzufügen (ein Slider, „Load more“), wird in React geschrieben und muss nach
  denselben Klicks dasselbe DOM ergeben ([Interaktive Teile](interaktive-teile.md)).

## 5. Einschalten

Ergänzen Sie die Definition oder den View-Typ in `RENDERED_BLOCKS` in `ssr/src/lib.ts`:

```ts
const RENDERED_BLOCKS: Record<string, readonly string[] | null> = {
  tpl_block: null, title: null, rich_text: null, column: null, two_columns: null, full_view: null, button: null,
  list: ['', 'list', 'grid', 'grid_featured', 'mini'],
  gallery: ['sushi_bar'],
};
```

`null` bedeutet jeden View-Typ. Solange der Eintrag fehlt, lehnt `unportedBlock()` die Seite weiter ab; eine halb
fertige Komponente erreicht also nie einen Besucher.

## 6. Bauen, testen, vergleichen

```bash
cd ssr && npm run typecheck && npm test && npm run build
./console exp:react:parity --url=https://www.example.com/react/fitness --ssr=http://127.0.0.1:7399 --min=99
```

Vergleichen Sie mehrere Seiten, die den Block mit verschiedenen Parametern nutzen: mit und ohne Container, mit
Hintergrundfarbe, seitenweise und nicht seitenweise. Ein seitenweiser Block wird außerdem durchgeklickt
([Interaktive Teile](interaktive-teile.md)).

## 7. Ausliefern

Legen Sie den neuen Build auf jeden Knoten, starten Sie den Dienst neu und leeren Sie den Cache, damit Seiten, die als
PHP-Entscheidung zwischengespeichert sind, neu gerendert werden:

```bash
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'
```

## Siehe auch

- [Block-Referenz](block-referenz.md)
- [Listenansichten und ITEM_SELECTION](listenansichten.md)
- [Das Paritäts-Gate](paritaets-gate.md)
- [Layouts (Kernel-API)](../layouts.md)
