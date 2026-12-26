# Gitarrentabulatur (`guitar_tab`)

Gitarren- oder Basstabulatur in einem Block mit fester Zeichenbreite und Stimmung.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `guitar_tab` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | nur Text |
| Im Standardsatz | nein |
| Symbol im Editor | `text-paragraph` |
| JavaScript | nein |
| Ausgaben | web |
| Suchindex | `title` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |
| `tuning` | Stimmung | Text | nein | `E A D G B E` | höchstens 60 Zeichen |
| `instrument` | Musikinstrument | Auswahl | nein | `guitar` | `guitar`, `bass`, `ukulele` |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="guitar_tab" custom:title="Example">Text</custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/guitar_tab.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
