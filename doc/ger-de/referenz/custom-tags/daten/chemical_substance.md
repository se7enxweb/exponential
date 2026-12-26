# Chemischer Stoff (`chemical_substance`)

Die Eckdaten eines Stoffes: Formel, CAS-Nummer, molare Masse, Schmelz- und Siedepunkt, Dichte und Gefahren.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `asterisk` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=chemical_substance` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `ChemicalSubstance` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `formula` | Formel | Text | –60 |
| `cas` | CAS-Nummer | Text | –12 |
| `molar_mass` | Molare Masse | Zahl | 0– |
| `melting` | Schmelzpunkt | Zahl |  |
| `boiling` | Siedepunkt | Zahl |  |
| `density` | Dichte | Zahl | 0– |
| `hazards` | Gefahren | Text | –300 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="chemical_substance" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/chemical_substance.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
