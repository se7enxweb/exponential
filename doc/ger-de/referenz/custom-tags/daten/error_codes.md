# Fehlercodes (`error_codes`)

Eine Referenztabelle von Fehlercodes mit Bedeutung und Abhilfe, etwa für eine API oder ein Gerät.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `exclamation-triangle` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=error_codes` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Codes: Bedeutung, Abhilfe | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="error_codes" custom:data="404=Not found, Check the address;429=Too many requests, Wait and retry"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/error_codes.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
