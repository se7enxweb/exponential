# Free shipping bar (`free_shipping_bar`)

A bar that tells the reader shipping is free from a given order value.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `free_shipping_bar` |
| In the default set | yes |
| Inline | no |
| Contains | `inline` |
| Icon | `local_shipping` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `free_from` | Free from order value | number | yes |  | 0 to 1000000000 |
| `currency` | Currency | select | no | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |
| `region` | Region | text | no |  | at most 200 characters |
| `info_url` | More information address | url | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="free_shipping_bar" custom:free_from="50" custom:region="Germany and Austria" custom:info_url="https://www.example.com/info">Text</custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/free_shipping_bar.tpl`, root element `<aside class="exp-tag exp-tag-free-shipping-bar">` with `data-exp-tag="free_shipping_bar"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
