# Inhaltsstatistik (`content_statistics`)

Eine Tabelle, wie viele Inhaltsobjekte jeder Klasse unter einem Ordner liegen, etwa Artikel, Bilder und Dateien.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `bar-chart-line` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=content_statistics` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `node` | Ordner | Knoten | Pflicht |
| `classes` | Inhaltsklassen | Text | Pflicht; –300 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="content_statistics" custom:node="2" custom:classes="article, image, file"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/content_statistics.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
