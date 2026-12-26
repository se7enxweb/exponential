# Radiostream (`radio_player`)

Ein Live-Internetradio mit Start- und Stopptaste, das bis zum Abspielen nichts lädt.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `radio_player` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | nichts (leer) |
| Im Standardsatz | nein |
| Symbol im Editor | `rss` |
| JavaScript | ja, `exp-media-audio.js`; ohne JavaScript bleibt der Inhalt lesbar |
| Ausgaben | web, E-Mail (eigene Vorlage) |
| schema.org | `RadioStation` (JSON-LD) |
| Suchindex | `station` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `url` | Streamadresse | Adresse (URL) | ja |  | nur https |
| `station` | Sender | Text | ja |  | höchstens 120 Zeichen |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="radio_player" custom:url="https://www.example.org/" custom:station="Example"></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/radio_player.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/radio_player.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
