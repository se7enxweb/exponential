# Veranstaltungsreihe (`event_series`)

Eine wiederkehrende Veranstaltungsreihe mit Rhythmus, Zeitraum und Ort; einzelne Termine können darin stehen, als schema.org-EventSeries.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `arrow-repeat` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=event_series` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Erlaubte Kind-Tags | `event`, `agenda_item` |
| schema.org | `EventSeries` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `frequency` | Rhythmus | Auswahl | Vorgabe `monthly`; `weekly` (Wöchentlich), `monthly` (Monatlich), `yearly` (Jährlich), `irregular` (Unregelmäßig) |
| `weekday` | Tag | Text | –60 |
| `start` | Von | Datum |  |
| `end` | Bis | Datum |  |
| `location` | Ort | Text | –200 |
| `url` | Website | Adresse (URL) |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="event_series" custom:title="Example" custom:weekday="First Friday"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/event_series.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
