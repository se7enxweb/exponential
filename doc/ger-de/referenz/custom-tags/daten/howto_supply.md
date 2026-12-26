# Material (`howto_supply`)

Etwas, das eine Anleitung verbraucht, etwa Farbe oder Schrauben, mit der benötigten Menge.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `box-seam` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=howto_supply` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| schema.org | `HowToSupply` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `name` | Material | Text | Pflicht; –200 |
| `amount` | Menge | Text | –60 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="howto_supply" custom:name="Wood glue" custom:amount="50 ml"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/howto_supply.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
