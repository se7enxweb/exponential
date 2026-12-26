# SWOT-Analyse (`swot_analysis`)

Stärken, Schwächen, Chancen und Risiken in vier beschrifteten Feldern, als Liste auf schmalen Bildschirmen und im Druck.

Punkte werden in jedem Feld mit `;` getrennt.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `layout-sidebar-inset` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=swot_analysis` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `strengths` | Stärken | Mehrzeiliger Text | –2000 |
| `weaknesses` | Schwächen | Mehrzeiliger Text | –2000 |
| `opportunities` | Chancen | Mehrzeiliger Text | –2000 |
| `threats` | Risiken | Mehrzeiliger Text | –2000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="swot_analysis" custom:strengths="Loyal customers;Strong brand"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/swot_analysis.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
