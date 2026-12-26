# Voucher instructions (`voucher_instructions`)

The steps to redeem a voucher or gift card, with its code.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `voucher_instructions` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `redeem` |
| Script | `customtags/exp-copy-text.js` (enhancement only, works without) |
| Outputs | web, e-mail (`email/voucher_instructions.tpl`), print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `code` | Code | text | no |  | at most 40 characters; `[A-Za-z0-9_-]{1,40}` |
| `valid_until` | Valid until | date | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="voucher_instructions" custom:title="Spring sale" custom:code="SPRING25"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/voucher_instructions.tpl`, root element `<section class="exp-tag exp-tag-voucher-instructions">` with `data-exp-tag="voucher_instructions"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail: `email/voucher_instructions.tpl`, static, no script and no form.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
