# Bereichssuche (`content_search`)

Ein Suchfeld, das nur einen Bereich der Website durchsucht, etwa die Hilfeseiten oder einen Produktkatalog.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `search` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=content_search` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `node` | Suchen unter | Knoten | Pflicht |
| `placeholder` | Platzhalter | Text | –100 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="content_search" custom:node="2"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/content_search.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
