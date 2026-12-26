# Buy now button (`buy_now_button`)

A button that puts a product of the shop in the basket and opens the basket to check out.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `buy_now_button` |
| In the default set | no |
| Inline | no |
| Contains | `none` |
| Icon | `shopping_cart_checkout` |
| Outputs | web, e-mail (`email/buy_now_button.tpl`), print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `object` | Product object ID | number | yes |  | 1 to 2147483647 |
| `quantity` | Quantity | number | no | `1` | 1 to 10000 |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="buy_now_button" custom:object="57" custom:label="Shop now"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/buy_now_button.tpl`, root element `<div class="exp-tag exp-tag-buy-now-button">` with `data-exp-tag="buy_now_button"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail: `email/buy_now_button.tpl`, static, no script and no form.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<div>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
