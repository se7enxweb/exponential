# Recipe (`recipe`)

A recipe with times, servings, category and cuisine; ingredients and steps go inside, marked up as a schema.org Recipe.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `journal-text` |
| In the default set | yes |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Allowed child tags | `recipe_ingredient`, `howto_step`, `howto_tip`, `nutrition_facts`, `difficulty_level` |
| schema.org | `Recipe` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `prep_time` | Preparation time in minutes | number | 0–10000 |
| `cook_time` | Cooking time in minutes | number | 0–10000 |
| `servings` | Servings | text | –60 |
| `category` | Category | text | –60 |
| `cuisine` | Cuisine | text | –60 |
| `diet` | Diet | select | default ``; `` (None), `vegetarian` (Vegetarian), `vegan` (Vegan), `glutenfree` (Gluten free), `lowlactose` (Low lactose) |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="recipe" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/recipe.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
