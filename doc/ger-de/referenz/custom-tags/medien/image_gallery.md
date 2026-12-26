# Bildergalerie (`image_gallery`)

Ein Raster aus Bildern eines Ordners oder aus eingefügten Bildern, groß in einer Lightbox geöffnet.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `image_gallery` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | ja |
| Symbol im Editor | `images` |
| JavaScript | ja, `exp-media-lightbox.js`; ohne JavaScript bleibt der Inhalt lesbar |
| Ausgaben | web, E-Mail (eigene Vorlage) |
| schema.org | `ImageGallery` (JSON-LD) |
| Suchindex | `title` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `folder` | Bilderordner | Knoten | nein |  |  |
| `columns` | Spalten | Auswahl | nein | `3` | `2`, `3`, `4`, `5`, `6` |
| `layout` | Anordnung | Auswahl | nein | `grid` | `grid`, `masonry`, `justified` |
| `lightbox` | In einer Lightbox öffnen | Ja/Nein | nein | `true` |  |
| `crop` | Auf gleiche Form zuschneiden | Ja/Nein | nein | `true` |  |
| `limit` | Anzahl der Einträge | Zahl | nein | `24` | 1 - 100 |
| `title` | Titel | Text | nein |  | höchstens 200 Zeichen |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="image_gallery" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/image_gallery.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/image_gallery.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
