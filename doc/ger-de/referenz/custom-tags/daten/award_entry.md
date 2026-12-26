# Auszeichnung (`award_entry`)

Eine Auszeichnung mit Jahr, Kategorie und verleihender Stelle.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `stars` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=award_entry` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `year` | Jahr | Zahl | 1000–9999 |
| `title` | Auszeichnung | Text | Pflicht; –200 |
| `category` | Kategorie | Text | –200 |
| `by` | Verliehen von | Text | –200 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="award_entry" custom:title="Example"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/award_entry.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
