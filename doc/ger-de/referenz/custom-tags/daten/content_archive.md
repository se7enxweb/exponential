# Archiv nach Monat (`content_archive`)

Listet die Inhalte unter einem Ordner nach Erscheinungsmonat gruppiert, etwa ein Blogarchiv.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `archive` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=content_archive` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `node` | Ordner | Knoten | Pflicht |
| `classes` | Inhaltsklassen | Text | –300 |
| `limit` | Anzahl der Einträge | Zahl | Vorgabe `50`; 1–300 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="content_archive" custom:node="2" custom:classes="article, blog_post"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/content_archive.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
