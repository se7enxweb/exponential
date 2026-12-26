# Nutrition facts (`nutrition_label_product`)

The nutrition values of a food per 100 g or per serving.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `nutrition_label_product` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `nutrition` |
| schema.org | `NutritionInformation` (servingSize ← serving) |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `serving` | Serving size | text | no |  | at most 60 characters |
| `calories` | Energy in kcal | number | no |  | 0 to 100000 |
| `fat` | Fat in g | number | no |  | 0 to 10000 |
| `carbohydrates` | Carbohydrates in g | number | no |  | 0 to 10000 |
| `sugar` | Sugar in g | number | no |  | 0 to 10000 |
| `protein` | Protein in g | number | no |  | 0 to 10000 |
| `salt` | Salt in g | number | no |  | 0 to 10000 |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="nutrition_label_product" custom:title="Spring sale"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/nutrition_label_product.tpl`, root element `<section class="exp-tag exp-tag-nutrition-label-product">` with `data-exp-tag="nutrition_label_product"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
