# Symbol (`icon`)

Ein Symbol aus dem Symbolsatz der Site, dekorativ oder mit Beschriftung für Screenreader.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `icon` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | im Text (inline) |
| Inhalt | nichts (leer) |
| Im Standardsatz | ja |
| Symbol im Editor | `star` |
| JavaScript | nein |
| Ausgaben | web |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `name` | Symbolname | Text | ja | `star` | höchstens 60 Zeichen; Format geprüft |
| `label` | Beschriftung für Screenreader | Text | nein |  | höchstens 120 Zeichen |
| `size` | Größe | Auswahl | nein | `text` | `text`, `large`, `huge` |
| `color` | Farbe | Farbtoken | nein |  |  |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph>A <custom name="icon" custom:name="star"></custom> inside a paragraph.</paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/icon.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
