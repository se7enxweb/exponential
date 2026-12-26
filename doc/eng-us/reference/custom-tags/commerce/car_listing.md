# Vehicle listing (`car_listing`)

A car or other vehicle for sale with make, model, year, mileage, fuel and price.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `car_listing` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `directions_car` |
| schema.org | `Car` (brand ← make, model ← model, vehicleModelDate ← year, image ← image, url ← url) |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `make` | Make | text | yes |  | at most 80 characters |
| `model` | Model | text | no |  | at most 80 characters |
| `year` | Year | number | no |  | 1800 to 2200 |
| `mileage` | Mileage in km | number | no |  | 0 to 10000000 |
| `fuel` | Fuel | select | no | `petrol` | `petrol`, `diesel`, `electric`, `hybrid`, `lpg`, `hydrogen` |
| `condition` | Condition | select | no | `new` | `new`, `used`, `refurbished` |
| `image` | Image address | url | no |  | https |
| `alt` | Image description | text | no |  | at most 200 characters |
| `price` | Price | number | no |  | 0 to 1000000000 |
| `currency` | Currency | select | no | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |
| `url` | Link address | url | no |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="car_listing" custom:make="Example" custom:image="https://www.example.com/images/product.jpg" custom:alt="The product from the front" custom:price="49.90" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/car_listing.tpl`, root element `<article class="exp-tag exp-tag-car-listing">` with `data-exp-tag="car_listing"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<article>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
