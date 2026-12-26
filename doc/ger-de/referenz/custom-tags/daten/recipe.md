# Rezept (`recipe`)

Ein Rezept mit Zeiten, Portionen, Kategorie und Küche; Zutaten und Schritte stehen darin, als schema.org-Recipe ausgezeichnet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `journal-text` |
| Im Standard-Set | ja |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Erlaubte Kind-Tags | `recipe_ingredient`, `howto_step`, `howto_tip`, `nutrition_facts`, `difficulty_level` |
| schema.org | `Recipe` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `prep_time` | Vorbereitungszeit in Minuten | Zahl | 0–10000 |
| `cook_time` | Kochzeit in Minuten | Zahl | 0–10000 |
| `servings` | Portionen | Text | –60 |
| `category` | Kategorie | Text | –60 |
| `cuisine` | Küche | Text | –60 |
| `diet` | Ernährungsform | Auswahl | Vorgabe ``; `` (Keine), `vegetarian` (Vegetarisch), `vegan` (Vegan), `glutenfree` (Glutenfrei), `lowlactose` (Laktosearm) |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="recipe" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/recipe.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
