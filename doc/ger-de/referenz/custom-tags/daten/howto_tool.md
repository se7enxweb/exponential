# Werkzeug (`howto_tool`)

Ein Werkzeug, das eine Anleitung braucht und nicht verbraucht, etwa ein Bohrer oder eine Leiter.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `tools` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=howto_tool` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| schema.org | `HowToTool` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `name` | Werkzeug | Text | Pflicht; –200 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="howto_tool" custom:name="Cordless drill"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/howto_tool.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
