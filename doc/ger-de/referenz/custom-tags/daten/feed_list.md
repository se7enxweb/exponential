# Feed-Liste (`feed_list`)

Listet die neuesten Einträge eines externen RSS- oder Atom-Feeds, auf dem Server von einem erlaubten Host gelesen und zwischengespeichert.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `rss` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=feed_list` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `source` | Adresse der Quelle | Adresse (URL) | Pflicht; https |
| `limit` | Anzahl der Einträge | Zahl | Vorgabe `5`; 1–50 |
| `show_date` | Datum zeigen | Ja/Nein | Vorgabe `true` |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="feed_list" custom:source="https://example.org/feed.xml"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/feed_list.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
