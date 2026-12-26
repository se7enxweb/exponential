# Ingredient (`recipe_ingredient`)

One ingredient of a recipe with its amount, such as 200 g flour.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `list-ul` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=recipe_ingredient` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `amount` | Amount | text | –40 |
| `name` | Ingredient | text | required; –200 |
| `note` | Note | text | –200 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="recipe_ingredient" custom:amount="200 g" custom:name="flour" custom:note="sifted"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/recipe_ingredient.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
