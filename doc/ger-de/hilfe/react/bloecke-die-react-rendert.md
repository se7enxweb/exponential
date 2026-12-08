---
title: Blöcke, die React rendert
audience: website-creator, editor, designer
category: layouts
order: 55
summary: Die Blockdefinitionen und Ansichtstypen von Layouts, die das React-Design so zeichnet wie das Media-Design, was mit jedem anderen Block geschieht, und dynamische Sammlungen, Seiten und Mehr laden.
keywords: Blöcke, Blockdefinitionen, Ansichtstypen, tpl_block, title, rich_text, column, two_columns, full_view, button, list, grid, grid_featured, mini, gallery, sushi_bar, block not ported, dynamische Sammlung, Mehr laden, totalCount
type: help
---
# Blöcke, die React rendert

| Blockdefinition | Ansichtstypen, die React zeichnet |
|---|---|
| `tpl_block` (Template-Block) | alle |
| `title` | alle |
| `rich_text` | alle |
| `column` | alle |
| `two_columns` | alle |
| `full_view` | alle |
| `button` | alle |
| `list` | `list`, `grid`, `grid_featured`, `mini` oder keiner |
| `gallery` | `sushi_bar` |

## Jeder andere Block

Ein Layout mit einem Block, der nicht in dieser Tabelle steht, oder ein `list`- oder `gallery`-Block mit einem anderen
Ansichtstyp schickt die ganze Seite an PHP (`X-Exp-SSR-Reason: block not ported: <Definition>`). Der Besucher sieht
die Seite von media, also dieselbe Seite. Diese Regel hält jede Seite vollständig: React zeichnet nie eine halbe Seite.

## Sammlungen und Seiten

- Dynamische Sammlungen (die neuesten Einträge eines Themas, eines Tags ...) werden über die API mit ihren Einträgen
  und ihrer Gesamtzahl gelesen; das Blättern funktioniert wie in media.
- Der Link **Load more** einer Liste mit Seiten hängt auf React-Seiten die nächsten Einträge an Ort und Stelle an;
  ohne JavaScript ist er ein Link zur nächsten Seite.
- Mit einem älteren Kernel, dessen API keine Gesamtzahl der Sammlung liefert, schickt eine dynamische Sammlung mit
  Seiten oder ohne Einträge die Seite an PHP.

## Eine Landingpage prüfen

```bash
curl -sI http://127.0.0.1:7390/react/fitness | grep -i '^x-exp-ssr-reason'   # leer, wenn React sie rendert
```

## Verwandte Seiten

- [Layouts und Blöcke auf React-Seiten](layouts-und-bloecke-auf-react-seiten.md)
- [Warum eine Seite bei PHP bleibt](warum-eine-seite-bei-php-bleibt.md)
