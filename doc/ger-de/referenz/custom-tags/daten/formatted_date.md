# Datum (`formatted_date`)

Ein Datum im Text im Format der Website-Sprache, für Suchmaschinen maschinenlesbar.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `calendar3` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=formatted_date` einschalten |
| Inline | ja |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `date` | Datum | Datum | Pflicht |
| `format` | Format | Auswahl | Vorgabe `long`; `short` (Kurz), `long` (Lang), `weekday` (Mit Wochentag), `year` (Nur Jahr), `month` (Monat und Jahr) |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="formatted_date" custom:date="2026-12-26"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/formatted_date.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
