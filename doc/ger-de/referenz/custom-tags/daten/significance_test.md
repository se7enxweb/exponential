# Signifikanztest (`significance_test`)

Das Ergebnis eines statistischen Tests: Verfahren, Teststatistik, Freiheitsgrade, p-Wert, Effektstärke und ob er auf dem gewählten Niveau signifikant ist.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `bar-chart-line` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=significance_test` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `test` | Verfahren | Text | Pflicht; –100 |
| `statistic` | Teststatistik | Zahl |  |
| `df` | Freiheitsgrade | Zahl | 0– |
| `p_value` | p-Wert | Zahl | Pflicht; 0–1 |
| `alpha` | Signifikanzniveau | Zahl | Vorgabe `0.05`; 0–1 |
| `effect` | Effektstärke | Text | –40 |
| `n` | Stichprobengröße | Zahl | 0– |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="significance_test" custom:test="Welch&#x27;s t-test" custom:p_value="0.012" custom:effect="d = 0.42"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/significance_test.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
