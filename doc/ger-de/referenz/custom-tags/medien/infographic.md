# Infografik (`infographic`)

Eine Infografik oder ein Diagrammbild mit vollständiger Textfassung zum Aufklappen.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `infographic` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | ja |
| Symbol im Editor | `bar-chart-line` |
| JavaScript | nein |
| Ausgaben | web |
| schema.org | `ImageObject` (JSON-LD) |
| Suchindex | `title`, `alt` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `image` | Bild | Bild (Knoten) | ja |  |  |
| `alt` | Alternativtext | Text | ja |  | höchstens 250 Zeichen |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="infographic" custom:image="123" custom:alt="Example" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/infographic.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
