# Podcast-Abo-Links (`podcast_subscribe`)

Links zum Abonnieren eines Podcasts in der eigenen App: Apple Podcasts, Spotify, eine weitere App und der RSS-Feed.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `podcast_subscribe` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | nichts (leer) |
| Im Standardsatz | nein |
| Symbol im Editor | `rss` |
| JavaScript | nein |
| Ausgaben | web |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `feed` | Feed-Adresse | Adresse (URL) | ja |  | nur https |
| `apple` | Apple-Podcasts-Adresse | Adresse (URL) | nein |  | nur https |
| `spotify` | Spotify-Adresse | Adresse (URL) | nein |  | nur https |
| `other` | Adresse einer weiteren App | Adresse (URL) | nein |  | nur https |
| `other_label` | Bezeichnung | Text | nein |  | höchstens 60 Zeichen |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="podcast_subscribe" custom:feed="https://www.example.org/"></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/podcast_subscribe.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
