# Fernsehfolge (`tv_episode`)

Eine Folge einer Fernsehserie mit Staffel, Nummer, Sendedatum und Regie, als schema.org-TVEpisode ausgezeichnet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `play-fill` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=tv_episode` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `TVEpisode` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `series` | Serie | Text | Pflicht; –200 |
| `season` | Staffel | Zahl | 0– |
| `episode` | Folge | Zahl | 0– |
| `aired` | Erstausstrahlung | Datum |  |
| `director` | Regie | Text | –200 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="tv_episode" custom:title="Example" custom:series="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/tv_episode.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
