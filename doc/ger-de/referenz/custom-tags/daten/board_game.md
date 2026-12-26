# Brettspiel (`board_game`)

Ein Brett- oder Kartenspiel mit Spielerzahl, Spieldauer, Alter, Autor und Verlag.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `puzzle` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=board_game` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `Game` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `players` | Spieler | Text | –20 |
| `minutes` | Spieldauer | Zahl | 1– |
| `age` | Alter ab | Zahl | 0–99 |
| `designer` | Autor | Text | –200 |
| `publisher` | Verlag | Text | –200 |
| `year` | Jahr | Zahl | 1000–9999 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="board_game" custom:title="Example" custom:players="2-4"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/board_game.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
