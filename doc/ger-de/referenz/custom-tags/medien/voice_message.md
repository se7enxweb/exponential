# Sprachnachricht (`voice_message`)

Eine aufgenommene Sprachnachricht mit sprechender Person, Datum, Player und aufklappbarem Transkript.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `voice_message` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | nein |
| Symbol im Editor | `chat-left-dots` |
| JavaScript | nein |
| Ausgaben | web, E-Mail (eigene Vorlage) |
| schema.org | `AudioObject` (JSON-LD) |
| Suchindex | `speaker` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `file` | Audiodatei | Knoten | ja |  |  |
| `speaker` | Sprechende Person | Text | ja |  | höchstens 120 Zeichen |
| `date` | Datum | Datum | nein |  |  |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="voice_message" custom:file="123" custom:speaker="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/voice_message.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/voice_message.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
