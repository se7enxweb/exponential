# Coupon (`coupon`)

A discount code the reader can copy, with what it gives and until when it is valid.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `coupon` |
| In the default set | yes |
| Inline | no |
| Contains | `block` |
| Icon | `confirmation_number` |
| Script | `customtags/exp-copy-text.js` (enhancement only, works without) |
| Outputs | web, e-mail (`email/coupon.tpl`), print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `code` | Code | text | yes |  | at most 40 characters; `[A-Za-z0-9_-]{1,40}` |
| `percent` | Discount in percent | number | no |  | 0 to 100 |
| `valid_until` | Valid until | date | no |  |  |
| `terms_url` | Terms and conditions address | url | no |  |  |
| `url` | Link address | url | no |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="coupon" custom:title="Spring sale" custom:code="SPRING25" custom:percent="25" custom:terms_url="https://www.example.com/terms" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/coupon.tpl`, root element `<aside class="exp-tag exp-tag-coupon">` with `data-exp-tag="coupon"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail: `email/coupon.tpl`, static, no script and no form.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
