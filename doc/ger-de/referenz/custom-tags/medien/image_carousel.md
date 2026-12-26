# Bilderkarussell (`image_carousel`)

Eine Reihe von Bildern eines Ordners, durch die man mit Schaltflächen, Wischen oder Pfeiltasten blättert.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `image_carousel` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | nichts (leer) |
| Im Standardsatz | ja |
| Symbol im Editor | `view-stacked` |
| JavaScript | ja, `exp-media-slider.js`; ohne JavaScript bleibt der Inhalt lesbar |
| Ausgaben | web, E-Mail (eigene Vorlage) |
| schema.org | `ImageGallery` (JSON-LD) |
| Suchindex | `title` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `folder` | Bilderordner | Knoten | ja |  |  |
| `autoplay` | Automatisch abspielen | Ja/Nein | nein | `false` |  |
| `interval` | Sekunden pro Folie | Zahl | nein | `6` | 3 - 30 |
| `dots` | Positionspunkte zeigen | Ja/Nein | nein | `true` |  |
| `limit` | Anzahl der Einträge | Zahl | nein | `12` | 1 - 100 |
| `title` | Titel | Text | nein |  | höchstens 200 Zeichen |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="image_carousel" custom:folder="123" custom:title="Example"></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/image_carousel.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/image_carousel.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
