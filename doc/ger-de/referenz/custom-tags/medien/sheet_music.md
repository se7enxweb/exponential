# Noten (`sheet_music`)

Noten als Bild oder PDF, mit Komponist, Tonart und Instrument.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `sheet_music` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | nein |
| Symbol im Editor | `file-earmark-music` |
| JavaScript | nein |
| Ausgaben | web |
| schema.org | `MusicComposition` (JSON-LD) |
| Suchindex | `title`, `composer` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |
| `composer` | Komponist | Text | nein |  | höchstens 200 Zeichen |
| `key` | Tonart | Text | nein |  | höchstens 40 Zeichen |
| `instrument` | Musikinstrument | Text | nein |  | höchstens 80 Zeichen |
| `image` | Bild | Bild (Knoten) | nein |  |  |
| `file` | Datei | Knoten | nein |  |  |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="sheet_music" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/sheet_music.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
