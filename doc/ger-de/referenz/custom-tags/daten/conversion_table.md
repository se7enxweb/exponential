# Umrechnungstabelle (`conversion_table`)

Listet Werte in einer Einheit neben ihren Entsprechungen in einer anderen Einheit, berechnet mit einem Faktor.

Jeder Wert wird mit `factor` multipliziert, dann wird `offset` addiert (bei Temperaturen: Faktor 1,8, Verschiebung 32 von °C nach °F).

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `arrow-repeat` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=conversion_table` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `from_unit` | Ausgangseinheit | Text | Pflicht; –30 |
| `to_unit` | Zieleinheit | Text | Pflicht; –30 |
| `factor` | Faktor | Zahl | Pflicht |
| `offset` | Verschiebung | Zahl | Vorgabe `0` |
| `values` | Werte | Text | Pflicht; –1000 |
| `decimals` | Nachkommastellen | Zahl | Vorgabe `2`; 0–6 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="conversion_table" custom:from_unit="km" custom:to_unit="mi" custom:factor="0.621371" custom:values="1,5,10,21.1,42.2"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/conversion_table.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
