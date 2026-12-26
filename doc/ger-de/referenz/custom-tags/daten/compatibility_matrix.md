# Kompatibilitätsmatrix (`compatibility_matrix`)

Zeigt, welche Versionen oder Produkte zusammenarbeiten, mit Markierungen für unterstützt, teilweise und nicht unterstützt.

Jede Markierung ist `yes`, `partly` oder `no`; anderes erscheint so, wie es geschrieben ist.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `check2-square` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=compatibility_matrix` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `series` | Spalten | Text | Pflicht; –400 |
| `data` | Zeilen mit Markierungen | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="compatibility_matrix" custom:series="PHP 8.1,PHP 8.3,PHP 8.5" custom:data="6.0.15=yes,yes,yes;6.0.14=yes,yes,partly;6.0.13=yes,partly,no"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/compatibility_matrix.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
