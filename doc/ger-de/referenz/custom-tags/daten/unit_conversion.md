# Einheitenumrechnung (`unit_conversion`)

Ein Wert im Text mit seiner Umrechnung in eine andere Einheit, etwa 10 km (6,2 mi) oder 20 °C (68 °F), auf dem Server berechnet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `arrow-down-up` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=unit_conversion` einschalten |
| Inline | ja |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `value` | Wert | Zahl | Pflicht |
| `conversion` | Umrechnung | Auswahl | Pflicht; Vorgabe `km_mi`; `km_mi` (Kilometer in Meilen), `mi_km` (Meilen in Kilometer), `kg_lb` (Kilogramm in Pfund), `lb_kg` (Pfund in Kilogramm), `c_f` (Celsius in Fahrenheit), `f_c` (Fahrenheit in Celsius), `m_ft` (Meter in Fuß), `ft_m` (Fuß in Meter), `l_gal` (Liter in US-Gallonen), `cm_in` (Zentimeter in Zoll) |
| `decimals` | Nachkommastellen | Zahl | Vorgabe `1`; 0–4 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="unit_conversion" custom:value="10" custom:conversion="km_mi"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/unit_conversion.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
