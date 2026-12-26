# Nutrition facts (`nutrition_facts`)

The nutrition facts of a serving: energy, fat, carbohydrates, sugar, protein, fiber and salt.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `table` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=nutrition_facts` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| schema.org | `NutritionInformation` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `serving` | Serving size | text | –60 |
| `calories` | Energy | number | 0– |
| `fat` | Fat | number | 0– |
| `saturated_fat` | Saturated fat | number | 0– |
| `carbohydrates` | Carbohydrates | number | 0– |
| `sugar` | Sugar | number | 0– |
| `protein` | Protein | number | 0– |
| `fiber` | Fiber | number | 0– |
| `salt` | Salt | number | 0– |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="nutrition_facts" custom:serving="100 g"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/nutrition_facts.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
