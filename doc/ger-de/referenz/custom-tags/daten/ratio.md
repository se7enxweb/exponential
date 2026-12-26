# Verhältnis (`ratio`)

Ein Anteil im Text wie 3 von 4, berechnet als Prozentwert im Satz.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `circle-half` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=ratio` einschalten |
| Inline | ja |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `part` | Teil | Zahl | Pflicht; 0– |
| `total` | Gesamt | Zahl | Pflicht; 0– |
| `show` | Anzeigen | Auswahl | Vorgabe `both`; `both` (Teil und Prozent), `percent` (Nur Prozent), `part` (Nur Teil) |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="ratio" custom:part="3" custom:total="4"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/ratio.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
