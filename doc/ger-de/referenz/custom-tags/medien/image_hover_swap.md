# Bildwechsel (`image_hover_swap`)

Ein Bild, das zu einem zweiten wechselt, wenn man darauf zeigt, es fokussiert oder eine Schaltfläche drückt.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `image_hover_swap` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Text und Inline-Tags (die Bildunterschrift) |
| Im Standardsatz | nein |
| Symbol im Editor | `arrow-repeat` |
| JavaScript | ja, `exp-media-swap.js`; ohne JavaScript bleibt der Inhalt lesbar |
| Ausgaben | web, E-Mail und Druck: statische Ersatzdarstellung |
| Suchindex | `alt` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `image` | Bild | Bild (Knoten) | ja |  |  |
| `hover` | Bild beim Darüberfahren | Bild (Knoten) | ja |  |  |
| `alt` | Alternativtext | Text | ja |  | höchstens 250 Zeichen |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="image_hover_swap" custom:image="123" custom:hover="123" custom:alt="Example">Caption text</custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/image_hover_swap.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
