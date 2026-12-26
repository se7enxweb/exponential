# Trainingsprotokoll (`workout_log`)

Ein Protokoll von Trainingseinheiten mit Datum, Aktivität, Dauer, Strecke und Anstrengung, mit den Summen darunter.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `journal-check` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=workout_log` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Einheiten: Aktivität, Minuten, km, Anstrengung 1 bis 10 | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="workout_log" custom:data="2027-01-03=Run, 45, 8.2, 6;2027-01-05=Bike, 90, 32, 5"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/workout_log.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
