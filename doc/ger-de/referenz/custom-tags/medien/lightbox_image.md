# Lightbox-Bild (`lightbox_image`)

Ein kleines Bild, das sich groß in einer Lightbox öffnet, mit Bildunterschrift.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `lightbox_image` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Text und Inline-Tags (die Bildunterschrift) |
| Im Standardsatz | ja |
| Symbol im Editor | `image` |
| JavaScript | ja, `exp-media-lightbox.js`; ohne JavaScript bleibt der Inhalt lesbar |
| Ausgaben | web, E-Mail und Druck: statische Ersatzdarstellung |
| schema.org | `ImageObject` (JSON-LD) |
| Suchindex | `alt` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `image` | Bild | Bild (Knoten) | ja |  |  |
| `alt` | Alternativtext | Text | nein |  | höchstens 250 Zeichen |
| `size` | Größe | Auswahl | nein | `medium` | `small`, `medium`, `large` |
| `alignment` | Ausrichtung | Auswahl | nein | `center` | `center`, `left`, `right`, `wide`, `full` |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="lightbox_image" custom:image="123">Caption text</custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/lightbox_image.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
