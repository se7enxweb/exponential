# Product card (`product_card`)

A product with image, price, availability and a link to buy it.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `product_card` |
| In the default set | yes |
| Inline | no |
| Contains | `block` |
| Icon | `inventory` |
| schema.org | `Product` (name ← name, image ← image, description ← @content, sku ← sku, brand ← brand, url ← url) |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `name` | Name | text | yes |  | at most 120 characters |
| `image` | Image address | url | no |  | https |
| `alt` | Image description | text | no |  | at most 200 characters |
| `price` | Price | number | no |  | 0 to 1000000000 |
| `old_price` | Previous price | number | no |  | 0 to 1000000000 |
| `currency` | Currency | select | no | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |
| `availability` | Availability | select | no | `in_stock` | `in_stock`, `out_of_stock`, `preorder`, `backorder`, `limited`, `discontinued` |
| `brand` | Brand | text | no |  | at most 120 characters |
| `sku` | SKU | text | no |  | at most 64 characters |
| `rating` | Rating out of 5 | number | no |  | 0 to 5 |
| `url` | Link address | url | no |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="product_card" custom:name="Pro plan" custom:image="https://www.example.com/images/product.jpg" custom:alt="The product from the front" custom:price="49.90" custom:old_price="59.90" custom:brand="Example" custom:sku="EX-1001" custom:rating="4.5" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/product_card.tpl`, root element `<article class="exp-tag exp-tag-product-card">` with `data-exp-tag="product_card"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<article>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
