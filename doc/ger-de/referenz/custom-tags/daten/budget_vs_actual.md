# Soll-Ist-Vergleich (`budget_vs_actual`)

Geplante gegen tatsächliche Beträge je Posten mit Abweichung, Überschreitungen im Text markiert.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `piggy-bank` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=budget_vs_actual` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Posten: Soll, Ist | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="budget_vs_actual" custom:data="Staff=50000,52000;Rent=18000,18000;Travel=6000,4000"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/budget_vs_actual.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
