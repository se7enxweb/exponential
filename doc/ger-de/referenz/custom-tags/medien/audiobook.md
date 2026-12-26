# Hörbuch (`audiobook`)

Ein Hörbuch mit Autor, Sprecher, Dauer, Cover und einer Hörprobe.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `audiobook` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | nein |
| Symbol im Editor | `book` |
| JavaScript | nein |
| Ausgaben | web |
| schema.org | `Audiobook` (JSON-LD) |
| Suchindex | `title`, `author`, `narrator` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |
| `author` | Autor | Text | ja |  | höchstens 200 Zeichen |
| `narrator` | Sprecher | Text | nein |  | höchstens 200 Zeichen |
| `duration` | Dauer | Text | nein |  | höchstens 12 Zeichen; Format geprüft |
| `image` | Titelbild | Bild (Knoten) | nein |  |  |
| `file` | Audiodatei | Knoten | nein |  |  |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="audiobook" custom:title="Example" custom:author="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/audiobook.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
