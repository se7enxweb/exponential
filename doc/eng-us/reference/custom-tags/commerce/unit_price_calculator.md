# Unit price calculator (`unit_price_calculator`)

A calculator for the price per unit from a total price and a quantity.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `unit_price_calculator` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `calculator` |
| Script | `customtags/exp-calculator.js` (needs JavaScript) |
| Outputs | web, e-mail (fallback), print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `price` | Price | number | no | `10` | 0 to 1000000000 |
| `quantity` | Quantity | number | no | `4` | 1 to 10000 |
| `currency` | Currency | select | no | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="unit_price_calculator" custom:title="Spring sale" custom:price="49.90"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/unit_price_calculator.tpl`, root element `<section class="exp-tag exp-tag-unit-price-calculator">` with `data-exp-tag="unit_price_calculator"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail and print: the shared fallback `customtag/fallback.tpl` (title and text).
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
