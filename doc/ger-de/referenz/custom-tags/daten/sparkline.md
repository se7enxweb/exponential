# Sparkline (`sparkline`)

Ein wortgroßes Liniendiagramm im Satz, das den Verlauf einiger Werte zeigt.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `graph-up-arrow` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=sparkline` einschalten |
| Inline | ja |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail (eigenes Template), Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `values` | Werte | Text | Pflicht; –1000 |
| `label` | Beschreibung für Screenreader | Text | Pflicht; –200 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="sparkline" custom:values="3,5,4,8,6,9" custom:label="Visits rose from 3 to 9 thousand"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/sparkline.tpl` und `.../ezxmltags/email/sparkline.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
