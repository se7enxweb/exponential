# Anleitung (`howto`)

Eine Schritt-für-Schritt-Anleitung mit Gesamtzeit, Kosten, Material und Werkzeug, als schema.org-HowTo ausgezeichnet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `list-task` |
| Im Standard-Set | ja |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Erlaubte Kind-Tags | `howto_step`, `howto_supply`, `howto_tool`, `howto_tip` |
| schema.org | `HowTo` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `total_time` | Gesamtzeit in Minuten | Zahl | 0– |
| `cost` | Geschätzte Kosten | Text | –60 |
| `yields` | Ergebnis | Text | –200 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="howto" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/howto.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
