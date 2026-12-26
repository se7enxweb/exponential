# Liveblog (`live_blog`)

Laufende Berichterstattung zu einem Ereignis mit zeitgestempelten Updates, neueste zuerst, als schema.org-LiveBlogPosting.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `megaphone` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=live_blog` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Erlaubte Kind-Tags | `live_blog_update` |
| schema.org | `LiveBlogPosting` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `start` | Beginn der Berichterstattung | Datum |  |
| `ended` | Berichterstattung beendet | Ja/Nein | Vorgabe `false` |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="live_blog"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/live_blog.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
