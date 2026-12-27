# Veranstaltungsliste (`event_list`)

Listet die Veranstaltungen unter einem Ordner, etwa die Termine eines Kalenders, neueste zuerst.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `calendar3` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=event_list` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `node` | Kalenderordner | Knoten | Pflicht |
| `limit` | Anzahl der Einträge | Zahl | Vorgabe `5`; 1–50 |
| `layout` | Darstellung | Auswahl | Vorgabe `list`; `list` (Liste), `compact` (Kompakte Liste), `cards` (Karten), `table` (Tabelle) |
| `show_intro` | Einleitung zeigen | Ja/Nein | Vorgabe `false` |
| `classes` | Inhaltsklassen | Text | –300 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="event_list" custom:node="2"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/event_list.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
