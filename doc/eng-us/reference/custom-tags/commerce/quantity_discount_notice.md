# Quantity discount note (`quantity_discount_notice`)

A discount from a quantity, such as 10 percent off from three items, inside a sentence.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `quantity_discount_notice` |
| In the default set | no |
| Inline | yes |
| Contains | `none` |
| Icon | `percent` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `quantity` | Quantity | number | yes | `1` | 1 to 10000 |
| `percent` | Discount in percent | number | yes |  | 0 to 100 |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<paragraph>Our price: <custom name="quantity_discount_notice" custom:quantity="1" custom:percent="25"></custom></paragraph>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/quantity_discount_notice.tpl`, root element `<span class="exp-tag exp-tag-quantity-discount-notice">` with `data-exp-tag="quantity_discount_notice"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<span>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
