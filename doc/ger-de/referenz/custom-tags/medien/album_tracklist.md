# Album-Titelliste (`album_tracklist`)

Ein Album mit Cover, Künstler, Jahr und der Liste seiner Titel.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `album_tracklist` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | nein |
| Symbol im Editor | `list-ul` |
| JavaScript | nein |
| Ausgaben | web |
| Erlaubte Kind-Tags | [`album_track`](album_track.md) |
| schema.org | `MusicAlbum` (JSON-LD) |
| Suchindex | `title`, `artist` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |
| `artist` | Künstler | Text | nein |  | höchstens 200 Zeichen |
| `year` | Jahr | Zahl | nein |  | 1000 - 3000 |
| `image` | Titelbild | Bild (Knoten) | nein |  |  |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="album_tracklist" custom:title="Example"><custom name="album_track" custom:title="Example"></custom></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/album_tracklist.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
