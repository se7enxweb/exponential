# Countdown (`countdown`)

Zählt Tage, Stunden, Minuten und Sekunden bis zu einem Zeitpunkt herunter und meldet, wenn er vorbei ist.

Ohne Skript erscheinen Datum und Uhrzeit; das Skript ergänzt die verbleibende Zeit und aktualisiert sie jede Sekunde, bei Wunsch nach reduzierter Bewegung jede Minute.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `hourglass-split` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=countdown` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |
| Skript | `customtags/countdown.js` (verbessert nur, ohne Skript lesbar) |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `date` | Datum | Datum | Pflicht |
| `time` | Uhrzeit | Text | Vorgabe `00:00`; –5 |
| `timezone` | Abstand zu UTC | Text | Vorgabe `+00:00`; –6 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="countdown" custom:date="2027-01-01" custom:timezone="+01:00"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/countdown.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
