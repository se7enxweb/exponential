# Zuletzt aktualisiert (`last_updated`)

Nennt, wann eine Seite oder ein anderes Inhaltsobjekt zuletzt geändert wurde, aus dem Inhalt selbst gelesen und daher nie veraltet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `calendar3` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=last_updated` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `node` | Inhalt | Knoten | Pflicht |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="last_updated" custom:node="2"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/last_updated.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
