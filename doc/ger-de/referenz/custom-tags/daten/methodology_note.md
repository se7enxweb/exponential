# Methodenhinweis (`methodology_note`)

Erklärt, wie Daten erhoben wurden: Methode, Zeitraum, Stichprobengröße und Fehlerspanne.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `info-circle` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=methodology_note` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `method` | Methode | Text | –300 |
| `period` | Zeitraum | Text | –100 |
| `sample` | Stichprobengröße | Zahl | 0– |
| `margin` | Fehlerspanne | Zahl | 0–100 |
| `conducted_by` | Durchgeführt von | Text | –200 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="methodology_note" custom:method="Online survey" custom:period="1 to 14 November 2026" custom:sample="1024"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/methodology_note.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
