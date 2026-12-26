# Spielfilm (`movie`)

Ein Film mit Plakat, Regie, Jahr, Laufzeit, Altersfreigabe und Trailer-Link.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `movie` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | nein |
| Symbol im Editor | `film` |
| JavaScript | nein |
| Ausgaben | web |
| schema.org | `Movie` (JSON-LD) |
| Suchindex | `title`, `director` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |
| `image` | Posterbild | Bild (Knoten) | nein |  |  |
| `director` | Regie | Text | nein |  | höchstens 200 Zeichen |
| `year` | Jahr | Zahl | nein |  | 1880 - 3000 |
| `runtime` | Laufzeit (Minuten) | Zahl | nein |  | 1 - 1000 |
| `rating` | Altersfreigabe | Text | nein |  | höchstens 20 Zeichen |
| `trailer` | Trailer-Adresse | Adresse (URL) | nein |  | nur https |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="movie" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/movie.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
