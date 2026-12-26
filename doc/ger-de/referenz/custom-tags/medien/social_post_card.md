# Social-Media-Karte (`social_post_card`)

Ein Beitrag aus einem sozialen Netzwerk als statische Karte mit Link, ohne Anfragen an Dritte.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `social_post_card` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | nein |
| Symbol im Editor | `chat-left-text` |
| JavaScript | nein |
| Ausgaben | web |
| schema.org | `SocialMediaPosting` (JSON-LD) |
| Suchindex | `author` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `url` | Beitragsadresse | Adresse (URL) | ja |  | nur https |
| `author` | Autor | Text | ja |  | höchstens 120 Zeichen |
| `platform` | Plattform | Text | nein |  | höchstens 60 Zeichen |
| `date` | Datum | Datum | nein |  |  |
| `image` | Bild | Bild (Knoten) | nein |  |  |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="social_post_card" custom:url="https://www.example.org/" custom:author="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/social_post_card.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
