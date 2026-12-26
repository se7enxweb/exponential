# Sportmannschaft (`sports_team`)

Eine Mannschaft mit Sportart, Liga, Spielstätte, Trainer und Gründungsjahr, als schema.org-SportsTeam ausgezeichnet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `people` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=sports_team` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `SportsTeam` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `sport` | Sportart | Text | –60 |
| `league` | Liga | Text | –100 |
| `ground` | Spielstätte | Text | –100 |
| `coach` | Trainer | Text | –100 |
| `founded` | Gegründet | Zahl | 1800–2200 |
| `url` | Website | Adresse (URL) |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="sports_team" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/sports_team.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
