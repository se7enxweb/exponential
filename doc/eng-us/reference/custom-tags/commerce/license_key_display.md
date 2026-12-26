# License key (`license_key_display`)

A software license key the customer can copy, with the product and version.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `license_key_display` |
| In the default set | no |
| Inline | no |
| Contains | `none` |
| Icon | `key` |
| Script | `customtags/exp-copy-text.js` (enhancement only, works without) |
| Outputs | web, e-mail (`email/license_key_display.tpl`), print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `name` | Name | text | no |  | at most 120 characters |
| `code` | Code | text | yes |  | at most 40 characters; `[A-Za-z0-9_-]{1,40}` |
| `version` | Version | text | no |  | at most 40 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="license_key_display" custom:name="Pro plan" custom:code="SPRING25"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/license_key_display.tpl`, root element `<aside class="exp-tag exp-tag-license-key-display">` with `data-exp-tag="license_key_display"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail: `email/license_key_display.tpl`, static, no script and no form.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
