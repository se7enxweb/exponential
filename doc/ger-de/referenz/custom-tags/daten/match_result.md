# Spielergebnis (`match_result`)

Das Ergebnis eines Spiels: beide Mannschaften, Spielstand, Datum, Ort und Wettbewerb, als schema.org-SportsEvent ausgezeichnet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `flag` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=match_result` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `home` | Heimmannschaft | Text | Pflicht; –200 |
| `away` | Gastmannschaft | Text | Pflicht; –200 |
| `home_score` | Tore Heim | Zahl | 0– |
| `away_score` | Tore Gast | Zahl | 0– |
| `date` | Datum | Datum |  |
| `venue` | Spielort | Text | –100 |
| `competition` | Wettbewerb | Text | –100 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="match_result" custom:home="Example" custom:away="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/match_result.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
