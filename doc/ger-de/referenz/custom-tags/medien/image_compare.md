# Bildvergleich (`image_compare`)

Zwei Bilder derselben Ansicht, vorher und nachher, mit einem Schieberegler verglichen.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `image_compare` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Text und Inline-Tags (die Bildunterschrift) |
| Im Standardsatz | ja |
| Symbol im Editor | `circle-half` |
| JavaScript | ja, `exp-image-compare.js`; ohne JavaScript bleibt der Inhalt lesbar |
| Ausgaben | web, E-Mail (eigene Vorlage) |
| Suchindex | `before_label`, `after_label` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `before` | Bild vorher | Bild (Knoten) | ja |  |  |
| `after` | Bild nachher | Bild (Knoten) | ja |  |  |
| `before_label` | Beschriftung vorher | Text | nein | `Before` | höchstens 40 Zeichen |
| `after_label` | Beschriftung nachher | Text | nein | `After` | höchstens 40 Zeichen |
| `orientation` | Richtung | Auswahl | nein | `horizontal` | `horizontal`, `vertical` |
| `start` | Startposition (%) | Zahl | nein | `50` | 0 - 100 |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="image_compare" custom:before="123" custom:after="123">Caption text</custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/image_compare.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/image_compare.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
