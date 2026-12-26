# Organigramm (`org_chart`)

Zeigt den Aufbau einer Organisation als Baum aus Kästen, gezeichnet aus einer verschachtelten Liste.

Schreiben Sie den Aufbau als verschachtelte Aufzählung in das Tag; jeder Punkt ist ein Kasten, seine Unterliste die Kästen darunter.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `diagram-3` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=org_chart` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="org_chart"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/org_chart.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
