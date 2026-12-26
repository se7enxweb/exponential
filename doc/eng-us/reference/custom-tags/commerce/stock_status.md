# Stock status (`stock_status`)

Whether a product is in stock, on pre-order or sold out, and from when it is available.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `stock_status` |
| In the default set | yes |
| Inline | yes |
| Contains | `none` |
| Icon | `inventory` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `availability` | Availability | select | yes | `in_stock` | `in_stock`, `out_of_stock`, `preorder`, `backorder`, `limited`, `discontinued` |
| `date` | Date | date | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<paragraph>Our price: <custom name="stock_status" custom:availability="in_stock"></custom></paragraph>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/stock_status.tpl`, root element `<span class="exp-tag exp-tag-stock-status">` with `data-exp-tag="stock_status"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<span>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
