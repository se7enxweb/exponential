# Pre-sale access (`pre_sale_access`)

Early access to a sale or tickets for members, with the start date and an access code.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `pre_sale_access` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `lock_open` |
| Script | `customtags/exp-copy-text.js` (enhancement only, works without) |
| Outputs | web, e-mail (`email/pre_sale_access.tpl`), print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | yes |  | at most 120 characters |
| `date` | Date | date | yes |  |  |
| `code` | Code | text | no |  | at most 40 characters; `[A-Za-z0-9_-]{1,40}` |
| `url` | Link address | url | no |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="pre_sale_access" custom:title="Spring sale" custom:date="2027-03-31" custom:code="SPRING25" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/pre_sale_access.tpl`, root element `<aside class="exp-tag exp-tag-pre-sale-access">` with `data-exp-tag="pre_sale_access"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail: `email/pre_sale_access.tpl`, static, no script and no form.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
