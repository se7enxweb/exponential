# Finanzkennzahlen (`financial_summary`)

Die wichtigsten Finanzkennzahlen eines Zeitraums: Umsatz, operatives Ergebnis, Jahresüberschuss, Cashflow und die Veränderung zum Vorjahr.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `piggy-bank` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=financial_summary` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `period` | Zeitraum | Text | –60 |
| `currency` | Währung | Text | Vorgabe `EUR`; –3 |
| `revenue` | Umsatz | Zahl |  |
| `operating_result` | Operatives Ergebnis | Zahl |  |
| `net_income` | Jahresüberschuss | Zahl |  |
| `cash_flow` | Cashflow | Zahl |  |
| `employees` | Beschäftigte | Zahl | 0– |
| `change` | Umsatzveränderung zum Vorjahr | Zahl |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="financial_summary" custom:period="FY 2026"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/financial_summary.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
