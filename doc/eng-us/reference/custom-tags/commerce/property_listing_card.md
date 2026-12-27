# Property listing (`property_listing_card`)

A house or flat for sale or rent with price, rooms, living area, location and image.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `property_listing_card` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `house` |
| schema.org | `Offer` (name ← title, price ← price, image ← image, url ← url, description ← @content) |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | yes |  | at most 120 characters |
| `offer` | Offer type | select | no | `for_sale` | `for_sale`, `for_rent` |
| `image` | Image address | url | no |  | https |
| `alt` | Image description | text | no |  | at most 200 characters |
| `price` | Price | number | no |  | 0 to 1000000000 |
| `currency` | Currency | select | no | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |
| `rooms` | Rooms | number | no |  | 0 to 1000 |
| `area` | Living area in m² | number | no |  | 0 to 1000000 |
| `location` | Location | text | no |  | at most 200 characters |
| `url` | Link address | url | no |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="property_listing_card" custom:title="Spring sale" custom:image="https://www.example.com/images/product.jpg" custom:alt="The product from the front" custom:price="49.90" custom:location="Hamburg" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/property_listing_card.tpl`, root element `<article class="exp-tag exp-tag-property-listing-card">` with `data-exp-tag="property_listing_card"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<article>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
