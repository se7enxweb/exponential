# Aktualisierungshinweis (`update_note`)

Nennt, dass ein Artikel nach der Veröffentlichung aktualisiert wurde, wann, und was ergänzt oder geändert wurde.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `arrow-clockwise` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=update_note` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `date` | Aktualisiert am | Datum | Pflicht |
| `time` | Uhrzeit | Text | –5 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="update_note" custom:date="2026-12-21"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/update_note.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
