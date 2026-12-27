# Abbildung (`figure`)

Ein Bild aus der Mediathek mit Bildunterschrift, Bildnachweis und Lizenz.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `figure` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Text und Inline-Tags (die Bildunterschrift) |
| Im Standardsatz | ja |
| Symbol im Editor | `image` |
| JavaScript | nein |
| Ausgaben | web |
| schema.org | `ImageObject` (JSON-LD) |
| Suchindex | `alt`, `credit` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `image` | Bild | Bild (Knoten) | ja |  |  |
| `alt` | Alternativtext | Text | nein |  | höchstens 250 Zeichen |
| `credit` | Bildnachweis | Text | nein |  | höchstens 200 Zeichen |
| `license` | Lizenz | Auswahl | nein | `none` | `none`, `cc0`, `cc_by`, `cc_by_sa`, `cc_by_nd`, `cc_by_nc`, `cc_by_nc_sa`, `cc_by_nc_nd`, `public_domain`, `copyright` |
| `link` | Verweis | Adresse (URL) | nein |  |  |
| `size` | Größe | Auswahl | nein | `large` | `small`, `medium`, `large`, `original` |
| `alignment` | Ausrichtung | Auswahl | nein | `center` | `center`, `left`, `right`, `wide`, `full` |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="figure" custom:image="123">Caption text</custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/figure.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
