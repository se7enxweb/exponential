# Radiosendung (`radio_show`)

Eine Radiosendung mit Sender, Moderation, Sendezeit, Bild und einem Link zum Anhören.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `radio_show` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | nein |
| Symbol im Editor | `megaphone` |
| JavaScript | nein |
| Ausgaben | web |
| schema.org | `RadioSeries` (JSON-LD) |
| Suchindex | `title`, `station`, `host` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |
| `station` | Sender | Text | ja |  | höchstens 120 Zeichen |
| `host` | Moderation | Text | nein |  | höchstens 200 Zeichen |
| `airtime` | Sendezeit | Text | nein |  | höchstens 120 Zeichen |
| `url` | Adresse der Sendung | Adresse (URL) | nein |  | nur https |
| `image` | Bild | Bild (Knoten) | nein |  |  |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="radio_show" custom:title="Example" custom:station="Example" custom:url="https://www.example.org/"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/radio_show.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
