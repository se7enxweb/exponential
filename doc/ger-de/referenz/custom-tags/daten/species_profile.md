# Artensteckbrief (`species_profile`)

Der Steckbrief einer Art: wissenschaftlicher Name, Familie, Verbreitung, Lebensraum, Größe und Gefährdungsstatus.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `globe2` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=species_profile` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `Taxon` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Trivialname | Text | Pflicht; –200 |
| `scientific` | Wissenschaftlicher Name | Text | Pflicht; –200 |
| `family` | Familie | Text | –100 |
| `distribution` | Verbreitung | Text | –300 |
| `habitat` | Lebensraum | Text | –300 |
| `size` | Größe | Text | –60 |
| `status` | Gefährdungsstatus | Auswahl | Vorgabe `LC`; `LC` (Nicht gefährdet), `NT` (Potenziell gefährdet), `VU` (Gefährdet), `EN` (Stark gefährdet), `CR` (Vom Aussterben bedroht), `EW` (In der Natur ausgestorben), `EX` (Ausgestorben), `DD` (Unzureichende Datenlage) |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="species_profile" custom:title="Example" custom:scientific="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/species_profile.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
