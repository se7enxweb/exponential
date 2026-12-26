# Weltuhr (`world_clock`)

Zeigt die aktuelle Uhrzeit an mehreren Orten zugleich, etwa an den Standorten eines Unternehmens.

Jede Zeile ist `ort=zeitzone`, mit einem IANA-Zeitzonennamen wie `Europe/Berlin`.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `globe2` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=world_clock` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |
| Skript | `customtags/world_clock.js` (nötig) |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Orte mit Zeitzonen | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="world_clock" custom:data="Berlin=Europe/Berlin;New York=America/New_York;Tokyo=Asia/Tokyo"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/world_clock.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
