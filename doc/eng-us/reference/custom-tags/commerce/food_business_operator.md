# Food business operator (`food_business_operator`)

The name and address of the business responsible for a food, as food labelling rules require.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `food_business_operator` |
| In the default set | no |
| Inline | no |
| Contains | `none` |
| Icon | `building-gear` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `operator` | Responsible business | text | yes |  | at most 200 characters |
| `address` | Address | textarea | yes |  | at most 300 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="food_business_operator" custom:operator="Example" custom:address="Example Street 1, 20095 Hamburg"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/food_business_operator.tpl`, root element `<div class="exp-tag exp-tag-food-business-operator">` with `data-exp-tag="food_business_operator"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<div>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
