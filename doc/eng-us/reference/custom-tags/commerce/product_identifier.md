# Product identifiers (`product_identifier`)

The article number, GTIN and manufacturer part number of a product, inside a sentence.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `product_identifier` |
| In the default set | no |
| Inline | yes |
| Contains | `none` |
| Icon | `qr_code` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `sku` | SKU | text | no |  | at most 64 characters |
| `gtin` | GTIN | text | no |  | `[0-9]{8,14}` |
| `mpn` | Manufacturer part number | text | no |  | at most 64 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<paragraph>Our price: <custom name="product_identifier" custom:sku="EX-1001" custom:gtin="4006381333931"></custom></paragraph>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/product_identifier.tpl`, root element `<span class="exp-tag exp-tag-product-identifier">` with `data-exp-tag="product_identifier"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<span>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
