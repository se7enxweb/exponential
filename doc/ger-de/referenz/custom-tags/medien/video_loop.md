# Videoschleife (`video_loop`)

Ein kurzer stummer Videoclip, der wie ein animiertes Bild wiederholt, mit Pausetaste.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `video_loop` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Text und Inline-Tags (die Bildunterschrift) |
| Im Standardsatz | nein |
| Symbol im Editor | `arrow-repeat` |
| JavaScript | ja, `exp-media-motion.js`; ohne JavaScript bleibt der Inhalt lesbar |
| Ausgaben | web, E-Mail und Druck: statische Ersatzdarstellung |
| Suchindex | `alt` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `file` | Videodatei | Knoten | ja |  |  |
| `poster` | Posterbild | Bild (Knoten) | ja |  |  |
| `alt` | Alternativtext | Text | ja |  | höchstens 250 Zeichen |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="video_loop" custom:file="123" custom:poster="123" custom:alt="Example">Caption text</custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/video_loop.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
