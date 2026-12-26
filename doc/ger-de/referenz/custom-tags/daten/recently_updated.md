# Kürzlich aktualisiert (`recently_updated`)

Listet die zuletzt geänderten Inhalte unter einem Ordner, mit dem Datum der Änderung.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `arrow-clockwise` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=recently_updated` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `node` | Ordner | Knoten | Pflicht |
| `limit` | Anzahl der Einträge | Zahl | Vorgabe `5`; 1–50 |
| `classes` | Inhaltsklassen | Text | –300 |
| `layout` | Darstellung | Auswahl | Vorgabe `list`; `list` (Liste), `compact` (Kompakte Liste), `cards` (Karten), `table` (Tabelle) |
| `show_date` | Datum zeigen | Ja/Nein | Vorgabe `true` |
| `show_intro` | Einleitung zeigen | Ja/Nein | Vorgabe `false` |
| `show_author` | Autor zeigen | Ja/Nein | Vorgabe `false` |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="recently_updated" custom:node="2" custom:classes="article, blog_post"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/recently_updated.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
