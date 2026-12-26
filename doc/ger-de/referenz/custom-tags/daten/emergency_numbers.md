# Notrufnummern (`emergency_numbers`)

Notruf- und Hilfenummern mit ihrem Zweck, jede Nummer ein Link, der sie auf einem Telefon anruft.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `phone` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=emergency_numbers` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Dienste: Nummer, wofür | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="emergency_numbers" custom:data="Emergency=112, Fire, ambulance, police;Medical on call=116117, Doctor outside office hours"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/emergency_numbers.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
