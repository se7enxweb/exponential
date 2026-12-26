# Abstimmungsergebnis (`vote_results`)

Das Ergebnis einer Abstimmung oder Wahl: Stimmen je Option oder Kandidat, ihr Anteil, die Beteiligung und ob eine Mehrheit erreicht wurde.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `check2-square` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=vote_results` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Stimmen je Option | Mehrzeiliger Text | Pflicht; –8000 |
| `electorate` | Stimmberechtigte | Zahl | 0– |
| `majority` | Nötige Mehrheit | Zahl | Vorgabe `50`; 0–100 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="vote_results" custom:data="Yes=1840;No=1210;Abstained=95"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/vote_results.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
