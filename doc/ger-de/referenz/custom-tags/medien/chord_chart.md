# Akkordblatt (`chord_chart`)

Liedtext mit Akkorden über den Wörtern, auf jedem Bildschirm an ihrer Stelle.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `chord_chart` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | nur Text |
| Im Standardsatz | nein |
| Symbol im Editor | `journal-text` |
| JavaScript | nein |
| Ausgaben | web |
| Suchindex | `title` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |
| `key` | Tonart | Text | nein |  | höchstens 40 Zeichen |
| `capo` | Kapodaster (Bund) | Zahl | nein |  | 0 - 12 |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="chord_chart" custom:title="Example">Text</custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/chord_chart.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
