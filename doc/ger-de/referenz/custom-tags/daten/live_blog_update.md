# Liveblog-Update (`live_blog_update`)

Ein zeitgestempeltes Update eines Liveblogs mit optionaler Überschrift.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `clock` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=live_blog_update` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `date` | Datum | Datum | Pflicht |
| `time` | Uhrzeit | Text | Pflicht; –5 |
| `headline` | Überschrift | Text | –200 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="live_blog_update" custom:date="2026-12-26" custom:time="14:05"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/live_blog_update.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
