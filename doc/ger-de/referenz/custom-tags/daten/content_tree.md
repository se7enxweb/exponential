# Inhaltsbaum (`content_tree`)

Zeigt die Ordner und Seiten unter einem Knoten als verschachtelte Liste über einige Ebenen, etwa eine Sitemap eines Bereichs.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `diagram-3` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=content_tree` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `node` | Ordner | Knoten | Pflicht |
| `depth` | Ebenen | Zahl | Vorgabe `2`; 1–4 |
| `classes` | Inhaltsklassen | Text | –300 |
| `limit` | Anzahl der Einträge | Zahl | Vorgabe `100`; 1–500 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="content_tree" custom:node="2" custom:classes="article, blog_post"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/content_tree.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
