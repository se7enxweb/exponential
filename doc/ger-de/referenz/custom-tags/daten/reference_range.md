# Referenzbereich (`reference_range`)

Eine Tabelle von Labor- oder Messwerten mit ihren Normalbereichen, etwa Blutwerte, Werte außerhalb markiert.

Der Tag nennt Fakten; er ersetzt keinen fachlichen Rat.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `table` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=reference_range` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Werte: gemessen, untere, obere Grenze, Einheit | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="reference_range" custom:data="Hemoglobin=14.2, 12, 16, g/dl;Glucose=112, 70, 99, mg/dl"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/reference_range.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
