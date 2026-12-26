# Inhaltsfeld (`content_field`)

Zeigt ein Feld eines anderen Inhaltsobjekts, etwa den Preis eines Produkts oder die Öffnungszeiten eines Büros, damit er an einer Stelle gepflegt wird.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `input-cursor-text` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=content_field` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `node` | Inhalt | Knoten | Pflicht |
| `field` | Feldkennung | Text | Pflicht; –60 |
| `label` | Beschriftung | Text | –100 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="content_field" custom:node="2" custom:field="price"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/content_field.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
