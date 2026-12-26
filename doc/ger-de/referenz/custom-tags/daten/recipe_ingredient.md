# Zutat (`recipe_ingredient`)

Eine Zutat eines Rezepts mit ihrer Menge, etwa 200 g Mehl.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `list-ul` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=recipe_ingredient` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `amount` | Menge | Text | –40 |
| `name` | Zutat | Text | Pflicht; –200 |
| `note` | Hinweis | Text | –200 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="recipe_ingredient" custom:amount="200 g" custom:name="flour" custom:note="sifted"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/recipe_ingredient.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
