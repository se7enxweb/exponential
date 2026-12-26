# Schallplatte (`vinyl_record`)

Eine Schallplatte mit Cover, Künstler, Plattenfirma, Katalognummer, Größe, Drehzahl und Jahr.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `vinyl_record` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | nein |
| Symbol im Editor | `collection-play` |
| JavaScript | nein |
| Ausgaben | web |
| schema.org | `MusicRelease` (JSON-LD) |
| Suchindex | `title`, `artist`, `publisher`, `catalog` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |
| `artist` | Künstler | Text | ja |  | höchstens 200 Zeichen |
| `publisher` | Plattenfirma | Text | nein |  | höchstens 200 Zeichen |
| `catalog` | Katalognummer | Text | nein |  | höchstens 60 Zeichen |
| `size` | Größe (Zoll) | Auswahl | nein | `12` | `7`, `10`, `12` |
| `speed` | Drehzahl (U/min) | Auswahl | nein | `33` | `33`, `45`, `78` |
| `year` | Jahr | Zahl | nein |  | 1880 - 3000 |
| `image` | Titelbild | Bild (Knoten) | nein |  |  |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="vinyl_record" custom:title="Example" custom:artist="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/vinyl_record.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
