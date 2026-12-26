# Leistungskennzahl (`kpi_card`)

Eine Leistungskennzahl mit aktuellem Wert, Ziel und Veränderung zur Vorperiode.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `speedometer2` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=kpi_card` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `label` | Kennzahl | Text | Pflicht; –120 |
| `value` | Wert | Zahl | Pflicht |
| `previous` | Vorheriger Wert | Zahl |  |
| `target` | Ziel | Zahl |  |
| `unit` | Einheit | Text | –20 |
| `period` | Zeitraum | Text | –60 |
| `better` | Besser ist | Auswahl | Vorgabe `higher`; `higher` (Höher), `lower` (Niedriger) |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="kpi_card" custom:label="Monthly active users" custom:value="48200" custom:previous="45100" custom:target="50000" custom:period="December 2026"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/kpi_card.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
