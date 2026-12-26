# Add to basket button (`add_to_cart_button`)

A button that puts a product of the shop into the basket.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `add_to_cart_button` |
| In the default set | yes |
| Inline | no |
| Contains | `none` |
| Icon | `add_shopping_cart` |
| Outputs | web, e-mail (`email/add_to_cart_button.tpl`), print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `object` | Product object ID | number | yes |  | 1 to 2147483647 |
| `quantity` | Quantity | number | no | `1` | 1 to 10000 |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="add_to_cart_button" custom:object="57" custom:label="Shop now"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/add_to_cart_button.tpl`, root element `<div class="exp-tag exp-tag-add-to-cart-button">` with `data-exp-tag="add_to_cart_button"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail: `email/add_to_cart_button.tpl`, static, no script and no form.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<div>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
