# Sprachdaten (`language_info`)

Die Eckdaten einer Sprache: Sprachfamilie, Sprecher, Schrift, Verbreitung und ISO-Code, als schema.org-Language.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `translate` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=language_info` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `Language` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Sprache | Text | Pflicht; –200 |
| `native` | Eigenbezeichnung | Text | –100 |
| `family` | Sprachfamilie | Text | –100 |
| `speakers` | Sprecher | Zahl | 0– |
| `script` | Schrift | Text | –100 |
| `spoken_in` | Gesprochen in | Text | –300 |
| `iso` | ISO-639-Code | Text | –3 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="language_info" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/language_info.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
