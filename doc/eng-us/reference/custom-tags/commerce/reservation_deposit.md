# Reservation deposit (`reservation_deposit`)

The deposit needed to reserve, and whether it is refunded.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `reservation_deposit` |
| In the default set | no |
| Inline | no |
| Contains | `inline` |
| Icon | `piggy-bank` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `amount` | Amount | number | yes |  | 0 to 1000000000 |
| `currency` | Currency | select | no | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |
| `refundable` | Refundable | boolean | no | `true` |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="reservation_deposit" custom:amount="1000">Text</custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/reservation_deposit.tpl`, root element `<aside class="exp-tag exp-tag-reservation-deposit">` with `data-exp-tag="reservation_deposit"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
