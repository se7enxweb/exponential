# Statische Karte (`static_map`)

Ein Kartenbild aus der Mediathek mit Link zum Ort auf OpenStreetMap, ohne Anfragen an Dritte.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `static_map` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Text und Inline-Tags (die Bildunterschrift) |
| Im Standardsatz | ja |
| Symbol im Editor | `geo-alt` |
| JavaScript | nein |
| Ausgaben | web |
| schema.org | `Place` (JSON-LD) |
| Suchindex | `title` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `image` | Bild | Bild (Knoten) | ja |  |  |
| `latitude` | Breitengrad | Zahl | ja | `0` | -90 - 90 |
| `longitude` | Längengrad | Zahl | ja | `0` | -180 - 180 |
| `zoom` | Zoomstufe | Zahl | nein | `14` | 1 - 19 |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="static_map" custom:image="123" custom:latitude="0" custom:longitude="0" custom:title="Example">Caption text</custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/static_map.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
