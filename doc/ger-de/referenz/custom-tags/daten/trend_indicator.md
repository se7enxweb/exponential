# Trendanzeige (`trend_indicator`)

Eine Veränderung in Prozent im Text, mit einem Pfeil, der sagt, ob ein Wert gestiegen oder gesunken ist.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `arrow-up-right` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=trend_indicator` einschalten |
| Inline | ja |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail (eigenes Template), Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `change` | Veränderung | Zahl | Pflicht |
| `unit_kind` | Anzeige als | Auswahl | Vorgabe `percent`; `percent` (Prozent), `points` (Prozentpunkte), `number` (Zahl) |
| `better` | Besser ist | Auswahl | Vorgabe `higher`; `higher` (Höher), `lower` (Niedriger) |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="trend_indicator" custom:change="4.2"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/trend_indicator.tpl` und `.../ezxmltags/email/trend_indicator.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
