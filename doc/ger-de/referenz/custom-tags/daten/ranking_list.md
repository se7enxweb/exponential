# Rangliste (`ranking_list`)

Eine geordnete Liste von Einträgen nach Rang mit ihrer Punktzahl, etwa eine Top Ten oder Bestenliste.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `star` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=ranking_list` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Einträge mit Punkten | Mehrzeiliger Text | Pflicht; –8000 |
| `unit` | Einheit | Text | –20 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="ranking_list" custom:data="Anna=982;Ben=941;Chiara=930"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/ranking_list.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
