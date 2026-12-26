# Laufender Zähler (`rate_counter`)

Ein Schätzwert, der von einem Startwert mit bekannter Rate pro Sekunde wächst, etwa der Energieverbrauch seit Jahresbeginn.

Ohne Skript zeigt das Tag die Rate und das Startdatum; das Skript ergänzt den laufenden Schätzwert und zählt nicht, wenn der Leser reduzierte Bewegung wünscht.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `clock-history` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=rate_counter` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |
| Skript | `customtags/rate_counter.js` (verbessert nur, ohne Skript lesbar) |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `label` | Beschriftung | Text | Pflicht; –200 |
| `start_value` | Wert am Startdatum | Zahl | Vorgabe `0` |
| `start` | Startdatum | Datum | Pflicht |
| `rate` | Zuwachs pro Sekunde | Zahl | Pflicht |
| `unit` | Einheit | Text | –20 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="rate_counter" custom:label="tonnes of CO2 emitted this year" custom:start="2026-01-01" custom:rate="1170"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/rate_counter.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
