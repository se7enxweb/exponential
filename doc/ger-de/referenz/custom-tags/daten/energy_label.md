# Energielabel (`energy_label`)

Die EU-Energieeffizienzklasse eines Produkts von A bis G mit dem Jahresverbrauch, die Klasse im Text neben der farbigen Skala.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `lightning` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=energy_label` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `class` | Effizienzklasse | Auswahl | Pflicht; Vorgabe `C`; `A` (A), `B` (B), `C` (C), `D` (D), `E` (E), `F` (F), `G` (G) |
| `consumption` | Verbrauch pro Jahr | Zahl | 0– |
| `unit` | Einheit | Text | Vorgabe `kWh`; –20 |
| `product` | Produkt | Text | –200 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="energy_label" custom:class="C"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/energy_label.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
