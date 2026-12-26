# Filmvorführung (`film_screening`)

Eine Filmvorführung mit Plakat, Datum, Beginn, Ort, Sprachfassung und Ticketlink.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `film_screening` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | nein |
| Symbol im Editor | `film` |
| JavaScript | nein |
| Ausgaben | web |
| schema.org | `ScreeningEvent` (JSON-LD) |
| Suchindex | `title`, `venue` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |
| `image` | Posterbild | Bild (Knoten) | nein |  |  |
| `date` | Datum | Datum | ja |  |  |
| `time` | Beginn | Text | nein |  | höchstens 20 Zeichen |
| `venue` | Spielort | Text | ja |  | höchstens 200 Zeichen |
| `version` | Sprachfassung | Text | nein |  | höchstens 80 Zeichen |
| `url` | Ticketadresse | Adresse (URL) | nein |  | nur https |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="film_screening" custom:title="Example" custom:date="2026-12-26" custom:venue="Example" custom:url="https://www.example.org/"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/film_screening.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
