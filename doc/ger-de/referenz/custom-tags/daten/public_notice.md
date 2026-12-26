# Amtliche Bekanntmachung (`public_notice`)

Eine amtliche Bekanntmachung mit erlassender Behörde, Aktenzeichen, Veröffentlichungsdatum und Aushangfrist.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `megaphone` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=public_notice` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `authority` | Erlassen von | Text | Pflicht; –200 |
| `reference` | Aktenzeichen | Text | –60 |
| `published` | Veröffentlicht am | Datum | Pflicht |
| `until` | Aushang bis | Datum |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="public_notice" custom:title="Example" custom:authority="Example" custom:published="2026-12-26"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/public_notice.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
