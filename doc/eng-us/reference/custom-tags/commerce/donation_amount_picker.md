# Donation amounts (`donation_amount_picker`)

Preset donation amounts the reader picks, each a link to the donation page with that amount.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `donation_amount_picker` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `payments` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `amounts` | Amounts (separated by ;) | text | yes | `10;25;50;100` | `[0-9]{1,7}(;[0-9]{1,7}){0,9}` |
| `currency` | Currency | select | no | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |
| `url` | Link address | url | yes |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="donation_amount_picker" custom:title="Spring sale" custom:amounts="10;25;50;100" custom:url="https://www.example.com/offer"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/donation_amount_picker.tpl`, root element `<section class="exp-tag exp-tag-donation-amount-picker">` with `data-exp-tag="donation_amount_picker"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
