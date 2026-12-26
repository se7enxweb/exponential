# Alter (`age`)

Ein Alter in Jahren im Text, aus einem Geburts- oder Gründungsdatum berechnet und daher beim Erzeugen der Seite immer aktuell.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `hourglass-split` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=age` einschalten |
| Inline | ja |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `date` | Geboren oder gegründet am | Datum | Pflicht |
| `label` | Beschriftung | Text | Vorgabe ``; –60 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="age" custom:date="1990-06-15"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/age.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
