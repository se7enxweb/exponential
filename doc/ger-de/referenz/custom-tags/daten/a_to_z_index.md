# Register von A bis Z (`a_to_z_index`)

Listet die Inhalte unter einem Ordner alphabetisch unter ihrem Anfangsbuchstaben, etwa ein Lexikon oder ein Mitarbeiterverzeichnis.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `list` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=a_to_z_index` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `node` | Ordner | Knoten | Pflicht |
| `classes` | Inhaltsklassen | Text | –300 |
| `limit` | Anzahl der Einträge | Zahl | Vorgabe `200`; 1–1000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="a_to_z_index" custom:node="2" custom:classes="article, blog_post"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/a_to_z_index.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
