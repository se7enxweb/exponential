# Affiliate product box (`affiliate_product_box`)

A product recommended with links to partner shops, marked as advertising.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `affiliate_product_box` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `storefront` |
| schema.org | `Product` (name ← name, image ← image, description ← @content) |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `name` | Name | text | yes |  | at most 120 characters |
| `image` | Image address | url | no |  | https |
| `alt` | Image description | text | no |  | at most 200 characters |
| `price` | Price | number | no |  | 0 to 1000000000 |
| `currency` | Currency | select | no | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |
| `merchant` | Shop | text | no |  | at most 120 characters |
| `url` | Link address | url | yes |  |  |
| `label` | Button text | text | no |  | at most 60 characters |
| `secondary_url` | Second link address | url | no |  |  |
| `secondary_label` | Second button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="affiliate_product_box" custom:name="Pro plan" custom:image="https://www.example.com/images/product.jpg" custom:alt="The product from the front" custom:price="49.90" custom:url="https://www.example.com/offer" custom:label="Shop now" custom:secondary_url="https://www.example.com/details" custom:secondary_label="Details"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/affiliate_product_box.tpl`, root element `<article class="exp-tag exp-tag-affiliate-product-box">` with `data-exp-tag="affiliate_product_box"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<article>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
