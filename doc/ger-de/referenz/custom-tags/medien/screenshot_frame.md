# Screenshot im Rahmen (`screenshot_frame`)

Ein Screenshot in einem Browser-, Telefon-, Tablet- oder Laptop-Rahmen.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `screenshot_frame` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Text und Inline-Tags (die Bildunterschrift) |
| Im Standardsatz | nein |
| Symbol im Editor | `laptop` |
| JavaScript | nein |
| Ausgaben | web |
| Suchindex | `alt` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `image` | Bild | Bild (Knoten) | ja |  |  |
| `alt` | Alternativtext | Text | ja |  | höchstens 250 Zeichen |
| `frame` | Rahmen | Auswahl | nein | `browser` | `browser`, `phone`, `tablet`, `laptop` |
| `address` | Adresse | Text | nein |  | höchstens 120 Zeichen |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="screenshot_frame" custom:image="123" custom:alt="Example">Caption text</custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/screenshot_frame.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
