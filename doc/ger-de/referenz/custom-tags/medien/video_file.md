# Videodatei (`video_file`)

Eine Videodatei aus der Mediathek mit Posterbild und Untertiteln, im Browser abgespielt.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `video_file` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | ja |
| Symbol im Editor | `film` |
| JavaScript | nein |
| Ausgaben | web, E-Mail (eigene Vorlage) |
| schema.org | `VideoObject` (JSON-LD) |
| Suchindex | `title` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `file` | Videodatei | Knoten | ja |  |  |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |
| `poster` | Posterbild | Bild (Knoten) | nein |  |  |
| `captions` | Untertitel | Knoten | nein |  |  |
| `loop` | Wiederholen | Ja/Nein | nein | `false` |  |
| `muted` | Stumm | Ja/Nein | nein | `false` |  |
| `start` | Start bei (Sekunden) | Zahl | nein |  | 0 - 86400 |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="video_file" custom:file="123" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/video_file.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/video_file.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
