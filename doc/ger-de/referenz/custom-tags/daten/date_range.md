# Zeitraum (`date_range`)

Eine Spanne im Text von einem Anfangs- zu einem Enddatum, kompakt geschrieben und maschinenlesbar.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `calendar3` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=date_range` einschalten |
| Inline | ja |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `start` | Von | Datum | Pflicht |
| `end` | Bis | Datum | Pflicht |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="date_range" custom:start="2027-03-12" custom:end="2027-03-14"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/date_range.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
