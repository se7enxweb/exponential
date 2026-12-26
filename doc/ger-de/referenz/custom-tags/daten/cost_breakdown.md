# Kostenaufstellung (`cost_breakdown`)

Wie sich ein Gesamtbetrag aus seinen Posten zusammensetzt, mit Anteil und Summe, etwa die Kosten eines Projekts.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `piggy-bank` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=cost_breakdown` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Posten mit Beträgen | Mehrzeiliger Text | Pflicht; –8000 |
| `unit` | Währung oder Einheit | Text | Vorgabe `EUR`; –20 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="cost_breakdown" custom:data="Staff=52000;Rent=18000;Equipment=9000;Travel=4000"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/cost_breakdown.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
