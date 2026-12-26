# Fernsehfolge (`tv_episode`)

Eine Folge einer Fernsehserie mit Staffel, Nummer, Sendetermin und Zusammenfassung.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `tv_episode` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | nein |
| Symbol im Editor | `display` |
| JavaScript | nein |
| Ausgaben | web |
| schema.org | `TVEpisode` (JSON-LD) |
| Suchindex | `title`, `series` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |
| `series` | Serie | Text | ja |  | höchstens 200 Zeichen |
| `season` | Staffel | Zahl | nein |  | 0 - 1000 |
| `episode` | Episodennummer | Zahl | nein |  | 0 - 10000 |
| `date` | Datum | Datum | nein |  |  |
| `image` | Bild | Bild (Knoten) | nein |  |  |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="tv_episode" custom:title="Example" custom:series="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/tv_episode.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).
