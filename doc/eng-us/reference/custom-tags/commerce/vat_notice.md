# VAT notice (`vat_notice`)

The legal note next to a price: VAT included or excluded, plus shipping, or free shipping.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `vat_notice` |
| In the default set | yes |
| Inline | yes |
| Contains | `none` |
| Icon | `info` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `kind` | Kind | select | no | `incl_vat` | `incl_vat`, `excl_vat`, `incl_vat_plus_shipping`, `incl_vat_free_shipping`, `vat_exempt` |
| `info_url` | More information address | url | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<paragraph>Our price: <custom name="vat_notice" custom:info_url="https://www.example.com/info"></custom></paragraph>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/vat_notice.tpl`, root element `<span class="exp-tag exp-tag-vat-notice">` with `data-exp-tag="vat_notice"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<span>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
