# Videoausschnitt (`video_clip`)

Ein Teil einer längeren Videodatei, von einer Start- bis zu einer Endzeit.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `video_clip` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | nein |
| Symbol im Editor | `film` |
| JavaScript | ja, `exp-media-time.js`; ohne JavaScript bleibt der Inhalt lesbar |
| Ausgaben | web, E-Mail (eigene Vorlage) |
| schema.org | `Clip` (JSON-LD) |
| Suchindex | `title` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `file` | Videodatei | Knoten | ja |  |  |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |
| `poster` | Posterbild | Bild (Knoten) | nein |  |  |
| `captions` | Untertitel | Knoten | nein |  |  |
| `start` | Start bei (Sekunden) | Zahl | ja | `0` | 0 - 86400 |
| `end` | Ende bei (Sekunden) | Zahl | nein |  | 1 - 86400 |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="video_clip" custom:file="123" custom:title="Example" custom:start="0"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/video_clip.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/video_clip.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
