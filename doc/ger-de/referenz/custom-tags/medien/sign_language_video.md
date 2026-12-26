# Gebärdensprachvideo (`sign_language_video`)

Eine Videodatei mit einem Gebärdensprachvideo daneben, das synchron läuft.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `sign_language_video` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | nichts (leer) |
| Im Standardsatz | nein |
| Symbol im Editor | `people` |
| JavaScript | ja, `exp-media-sync.js`; ohne JavaScript bleibt der Inhalt lesbar |
| Ausgaben | web, E-Mail (eigene Vorlage) |
| schema.org | `VideoObject` (JSON-LD) |
| Suchindex | `title` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `file` | Videodatei | Knoten | ja |  |  |
| `sign` | Gebärdensprachvideo | Knoten | ja |  |  |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |
| `poster` | Posterbild | Bild (Knoten) | nein |  |  |
| `captions` | Untertitel | Knoten | nein |  |  |
| `language` | Sprache | Text | nein |  | höchstens 35 Zeichen; Format geprüft |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="sign_language_video" custom:file="123" custom:sign="123" custom:title="Example"></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/sign_language_video.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/sign_language_video.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
