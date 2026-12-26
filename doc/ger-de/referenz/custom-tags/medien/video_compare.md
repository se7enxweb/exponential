# Videovergleich (`video_compare`)

Zwei Videodateien nebeneinander, die gemeinsam abspielen, anhalten und springen, für vorher und nachher.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `video_compare` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | nichts (leer) |
| Im Standardsatz | nein |
| Symbol im Editor | `file-diff` |
| JavaScript | ja, `exp-media-sync.js`; ohne JavaScript bleibt der Inhalt lesbar |
| Ausgaben | web, E-Mail (eigene Vorlage) |
| Suchindex | `title` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `before` | Videodatei | Knoten | ja |  |  |
| `after` | Zweites Video | Knoten | ja |  |  |
| `before_label` | Beschriftung vorher | Text | nein | `Before` | höchstens 40 Zeichen |
| `after_label` | Beschriftung nachher | Text | nein | `After` | höchstens 40 Zeichen |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="video_compare" custom:before="123" custom:after="123" custom:title="Example"></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/video_compare.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/video_compare.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
