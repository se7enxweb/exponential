# Product link (`product_link`)

A link to a product inside a sentence, with its price.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `product_link` |
| In the default set | yes |
| Inline | yes |
| Contains | `inline` |
| Icon | `link` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `url` | Link address | url | yes |  |  |
| `price` | Price | number | no |  | 0 to 1000000000 |
| `currency` | Currency | select | no | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<paragraph>Our price: <custom name="product_link" custom:url="https://www.example.com/offer" custom:price="49.90">Text</custom></paragraph>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/product_link.tpl`, root element `<span class="exp-tag exp-tag-product-link">` with `data-exp-tag="product_link"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<span>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
