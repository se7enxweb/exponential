# Größe mit Einheit (`quantity`)

Ein Wert mit Einheit im Text, etwa 42 km oder 3,5 kg, maschinenlesbar als schema.org-Wert mit Einheit.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `123` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=quantity` einschalten |
| Inline | ja |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `value` | Wert | Zahl | Pflicht |
| `unit` | Einheit | Text | Pflicht; –20 |
| `unit_code` | UN/CEFACT-Einheitencode | Text | –3 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="quantity" custom:value="42.195" custom:unit="km" custom:unit_code="KMT"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/quantity.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
