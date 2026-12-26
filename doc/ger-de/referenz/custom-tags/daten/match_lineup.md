# Aufstellung (`match_lineup`)

Die Aufstellung einer Mannschaft für ein Spiel: Rückennummer, Spieler und Position, die Auswechselspieler danach.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `people` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=match_lineup` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Rückennummern: Spieler, Position | Mehrzeiliger Text | Pflicht; –8000 |
| `team` | Mannschaft | Text | –100 |
| `formation` | Formation | Text | –20 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="match_lineup" custom:data="1=A. Keeper, Goalkeeper;4=B. Back, Defender;10=C. Playmaker, Midfielder" custom:formation="4-3-3"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/match_lineup.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
