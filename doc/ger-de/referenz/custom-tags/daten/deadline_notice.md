# Fristhinweis (`deadline_notice`)

Nennt eine Frist und ob sie offen ist, bald endet oder abgelaufen ist, etwa für Bewerbungen oder Stellungnahmen.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `exclamation-diamond` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=deadline_notice` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |
| Skript | `customtags/countdown.js` (verbessert nur, ohne Skript lesbar) |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `date` | Frist | Datum | Pflicht |
| `time` | Uhrzeit | Text | Vorgabe `23:59`; –5 |
| `soon_days` | Tage, die als bald gelten | Zahl | Vorgabe `7`; 0–90 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="deadline_notice" custom:date="2027-01-31"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/deadline_notice.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
