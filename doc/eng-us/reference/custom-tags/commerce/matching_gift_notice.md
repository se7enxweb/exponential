# Matching gift (`matching_gift_notice`)

A campaign in which a sponsor doubles every donation until a date or amount.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `matching_gift_notice` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `plus-circle` |
| Script | `customtags/exp-countdown.js` (enhancement only, works without) |
| Outputs | web, e-mail (`email/matching_gift_notice.tpl`), print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `amount` | Amount | number | no |  | 0 to 1000000000 |
| `currency` | Currency | select | no | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |
| `deadline` | Ends on | date | no |  |  |
| `url` | Link address | url | no |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="matching_gift_notice" custom:title="Spring sale" custom:amount="1000" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/matching_gift_notice.tpl`, root element `<section class="exp-tag exp-tag-matching-gift-notice">` with `data-exp-tag="matching_gift_notice"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail: `email/matching_gift_notice.tpl`, static, no script and no form.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
