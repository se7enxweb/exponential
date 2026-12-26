# Podcast-Episode (`podcast_episode`)

Eine Podcast-Episode mit Player, Nummer, Datum und Shownotes.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `podcast_episode` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | ja |
| Symbol im Editor | `file-earmark-music` |
| JavaScript | nein |
| Ausgaben | web, E-Mail (eigene Vorlage) |
| schema.org | `PodcastEpisode` (JSON-LD) |
| Suchindex | `title`, `show` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `file` | Episodendatei | Knoten | ja |  |  |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |
| `show` | Sendung | Text | nein |  | höchstens 120 Zeichen |
| `episode` | Episodennummer | Zahl | nein |  | 0 - 100000 |
| `season` | Staffel | Zahl | nein |  | 0 - 1000 |
| `date` | Datum | Datum | nein |  |  |
| `duration` | Dauer | Text | nein |  | höchstens 12 Zeichen; Format geprüft |
| `image` | Titelbild | Bild (Knoten) | nein |  |  |
| `transcript` | Transkript | Knoten | nein |  |  |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="podcast_episode" custom:file="123" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/podcast_episode.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/podcast_episode.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
