# Chemisches Element (`periodic_element`)

Die Daten eines chemischen Elements: Symbol, Ordnungszahl, Atommasse, Gruppe, Periode, Kategorie und Aggregatzustand.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `asterisk` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=periodic_element` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `ChemicalSubstance` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Element | Text | Pflicht; –200 |
| `symbol` | Symbol | Text | Pflicht; –3 |
| `number` | Ordnungszahl | Zahl | Pflicht; 1–200 |
| `mass` | Atommasse | Zahl | 0– |
| `group` | Gruppe | Zahl | 1–18 |
| `period` | Periode | Zahl | 1–8 |
| `category` | Kategorie | Text | –60 |
| `state` | Zustand bei 20 °C | Auswahl | Vorgabe `solid`; `solid` (Fest), `liquid` (Flüssig), `gas` (Gasförmig) |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="periodic_element" custom:title="Example" custom:symbol="Example" custom:number="3"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/periodic_element.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
