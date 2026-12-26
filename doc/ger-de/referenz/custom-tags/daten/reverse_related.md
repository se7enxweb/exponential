# Verlinkt von (`reverse_related`)

Listet die Inhalte, die auf ein Objekt verweisen, etwa jeden Artikel, der eine Produktseite erwähnt.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `arrow-repeat` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=reverse_related` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `node` | Inhalt | Knoten | Pflicht |
| `limit` | Anzahl der Einträge | Zahl | Vorgabe `5`; 1–50 |
| `layout` | Darstellung | Auswahl | Vorgabe `list`; `list` (Liste), `compact` (Kompakte Liste), `cards` (Karten), `table` (Tabelle) |
| `show_date` | Datum zeigen | Ja/Nein | Vorgabe `true` |
| `show_intro` | Einleitung zeigen | Ja/Nein | Vorgabe `false` |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="reverse_related" custom:node="2"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/reverse_related.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
