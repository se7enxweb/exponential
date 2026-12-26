# Fahrzeugdaten (`vehicle_specs`)

Die Daten eines Fahrzeugs: Hersteller, Modell, Baujahr, Antrieb, Leistung, Verbrauch, Reichweite und Sitzplätze, als schema.org-Vehicle.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `speedometer` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=vehicle_specs` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `Vehicle` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Modell | Text | Pflicht; –200 |
| `make` | Hersteller | Text | –100 |
| `year` | Jahr | Zahl | 1000–9999 |
| `fuel` | Antrieb | Auswahl | Vorgabe `electric`; `electric` (Elektrisch), `hybrid` (Hybrid), `petrol` (Benzin), `diesel` (Diesel), `hydrogen` (Wasserstoff) |
| `power` | Leistung | Zahl | 0– |
| `consumption` | Verbrauch | Text | –40 |
| `range` | Reichweite | Zahl | 0– |
| `seats` | Sitzplätze | Zahl | 1–100 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="vehicle_specs" custom:title="Example" custom:consumption="16.5 kWh/100 km"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/vehicle_specs.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
