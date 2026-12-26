# Monatskalender (`date_calendar`)

Ein Kalender eines Monats mit markierten Tagen, etwa Öffnungstagen, Fristen oder Ferien.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `calendar3` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=date_calendar` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `month` | Ein Tag im Monat | Datum | Pflicht |
| `days` | Markierte Tage | Text | –200 |
| `legend` | Bedeutung der Markierung | Text | –100 |
| `first_day` | Woche beginnt am | Auswahl | Vorgabe `monday`; `monday` (Montag), `sunday` (Sonntag) |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="date_calendar" custom:month="2027-02-01" custom:days="3,14,22" custom:legend="Market days"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/date_calendar.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
