# Fundraising goal (`donation_progress`)

A fundraising goal with the amount raised so far as a progress bar and a link to give.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `donation_progress` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `volunteer_activism` |
| Script | `customtags/exp-countdown.js` (enhancement only, works without) |
| Outputs | web, e-mail (`email/donation_progress.tpl`), print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `goal` | Goal | number | yes |  | 0 to 1000000000 |
| `raised` | Raised so far | number | yes |  | 0 to 1000000000 |
| `currency` | Currency | select | no | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |
| `deadline` | Ends on | date | no |  |  |
| `url` | Link address | url | no |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="donation_progress" custom:title="Spring sale" custom:goal="10000" custom:raised="6500" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/donation_progress.tpl`, root element `<section class="exp-tag exp-tag-donation-progress">` with `data-exp-tag="donation_progress"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail: `email/donation_progress.tpl`, static, no script and no form.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
