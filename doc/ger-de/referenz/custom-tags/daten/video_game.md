# Videospiel (`video_game`)

Ein Videospiel mit Entwickler, Publisher, Plattformen, Jahr und Altersfreigabe, als schema.org-VideoGame ausgezeichnet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `puzzle` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=video_game` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `VideoGame` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `developer` | Entwickler | Text | –200 |
| `publisher` | Publisher | Text | –200 |
| `platforms` | Plattformen | Text | –200 |
| `year` | Jahr | Zahl | 1000–9999 |
| `age_rating` | Altersfreigabe | Text | –20 |
| `players` | Spieler | Text | –40 |
| `genre` | Genre | Text | –100 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="video_game" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/video_game.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
