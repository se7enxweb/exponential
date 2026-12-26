# Kunstwerk (`artwork`)

Ein Kunstwerk mit Künstler, Titel, Jahr, Technik und Maßen, wie ein Museumsschild.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `artwork` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | nein |
| Symbol im Editor | `brush` |
| JavaScript | nein |
| Ausgaben | web |
| schema.org | `VisualArtwork` (JSON-LD) |
| Suchindex | `title`, `artist`, `medium` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `image` | Bild | Bild (Knoten) | ja |  |  |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |
| `artist` | Künstler | Text | ja |  | höchstens 200 Zeichen |
| `year` | Jahr | Text | nein |  | höchstens 40 Zeichen |
| `medium` | Technik | Text | nein |  | höchstens 200 Zeichen |
| `dimensions` | Maße | Text | nein |  | höchstens 120 Zeichen |
| `credit` | Bildnachweis | Text | nein |  | höchstens 250 Zeichen |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="artwork" custom:image="123" custom:title="Example" custom:artist="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/artwork.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
