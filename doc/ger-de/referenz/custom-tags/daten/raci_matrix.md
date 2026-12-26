# RACI-Matrix (`raci_matrix`)

Wer für jede Aufgabe verantwortlich, rechenschaftspflichtig, zu konsultieren und zu informieren ist, mit für Screenreader erklärten Buchstaben.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `people` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=raci_matrix` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Aufgaben mit einem Buchstaben je Rolle | Mehrzeiliger Text | Pflicht; –8000 |
| `series` | Rollen | Text | Pflicht; –400 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="raci_matrix" custom:data="Budget=A,R,C,I;Launch=I,A,R,C" custom:series="Board, Lead, Team, Staff"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/raci_matrix.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
