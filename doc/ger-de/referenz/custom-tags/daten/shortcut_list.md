# Tastenkürzel (`shortcut_list`)

Eine Tabelle von Tastenkürzeln mit Tasten und Wirkung, auf Wunsch mit eigenen Tasten für macOS.

Jede Zeile ist `aktion=tasten, macOS-tasten`; Tasten werden mit `+` getrennt.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `terminal` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=shortcut_list` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Aktionen mit Tasten | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="shortcut_list" custom:data="Save=Ctrl+S, Cmd+S;Find=Ctrl+F, Cmd+F"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/shortcut_list.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
