# Contract summary (`contract_summary`)

The key terms of a contract before it is signed: price, term, notice period and renewal.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `contract_summary` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `file-earmark-text` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `price` | Price | number | no |  | 0 to 1000000000 |
| `currency` | Currency | select | no | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |
| `period` | Billing period | select | no | `month` | `month`, `year`, `week`, `day`, `once` |
| `term` | Term in months | number | no |  | 1 to 600 |
| `notice_period` | Notice period | text | no |  | at most 80 characters |
| `auto_renewal` | Renews automatically | boolean | no | `false` |  |
| `info_url` | More information address | url | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="contract_summary" custom:title="Spring sale" custom:price="49.90" custom:info_url="https://www.example.com/info"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/contract_summary.tpl`, root element `<section class="exp-tag exp-tag-contract-summary">` with `data-exp-tag="contract_summary"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
