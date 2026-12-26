# Inhaltsanzahl (`content_count`)

Eine Zahl im Text: die Anzahl der Inhaltsobjekte unter einem Ordner, etwa die Zahl der Rezepte oder offenen Stellen.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `123` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=content_count` einschalten |
| Inline | ja |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `node` | Ordner | Knoten | Pflicht |
| `classes` | Inhaltsklassen | Text | –300 |
| `label` | Beschriftung | Text | –100 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="content_count" custom:node="2" custom:classes="article, blog_post" custom:label="recipes"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/content_count.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
