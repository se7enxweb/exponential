# Verfügbare Übersetzungen (`available_translations`)

Listet die Sprachen, in denen eine Seite vorliegt, jede mit der Übersetzung verlinkt.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `translate` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=available_translations` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `node` | Inhalt | Knoten | Pflicht |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="available_translations" custom:node="2"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/available_translations.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
