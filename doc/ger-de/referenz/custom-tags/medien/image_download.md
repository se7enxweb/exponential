# Bild-Download (`image_download`)

Ein Bild zum Download in mehreren Größen, etwa ein Pressefoto oder Hintergrundbild.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `image_download` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Text und Inline-Tags (die Bildunterschrift) |
| Im Standardsatz | nein |
| Symbol im Editor | `download` |
| JavaScript | nein |
| Ausgaben | web |
| Suchindex | `alt`, `credit` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `image` | Bild | Bild (Knoten) | ja |  |  |
| `alt` | Alternativtext | Text | ja |  | höchstens 250 Zeichen |
| `credit` | Bildnachweis | Text | nein |  | höchstens 200 Zeichen |
| `sizes` | Download-Größen | Auswahl | nein | `all` | `all`, `large`, `original` |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="image_download" custom:image="123" custom:alt="Example">Caption text</custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/image_download.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
