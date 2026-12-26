# Inhalte einer Klasse (`content_by_class`)

Listet jedes Inhaltsobjekt einer Klasse irgendwo unter einem Knoten, etwa alle Produkte oder alle Standorte, nach Name.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `collection` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=content_by_class` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `node` | Unter | Knoten | Pflicht |
| `classes` | Inhaltsklasse | Text | Pflicht; –300 |
| `limit` | Anzahl der Einträge | Zahl | Vorgabe `20`; 1–200 |
| `layout` | Darstellung | Auswahl | Vorgabe `list`; `list` (Liste), `compact` (Kompakte Liste), `cards` (Karten), `table` (Tabelle) |
| `show_intro` | Einleitung zeigen | Ja/Nein | Vorgabe `false` |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="content_by_class" custom:node="2" custom:classes="product"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/content_by_class.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
