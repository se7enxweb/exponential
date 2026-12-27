# Order deadline notice (`order_cutoff_notice`)

The last day to order for delivery before a holiday or date.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `order_cutoff_notice` |
| In the default set | no |
| Inline | no |
| Contains | `inline` |
| Icon | `calendar-event` |
| Script | `customtags/exp-countdown.js` (enhancement only, works without) |
| Outputs | web, e-mail (`email/order_cutoff_notice.tpl`), print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `date` | Date | date | yes |  |  |
| `title` | Title | text | no |  | at most 120 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="order_cutoff_notice" custom:date="2027-03-31" custom:title="Spring sale">Text</custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/order_cutoff_notice.tpl`, root element `<aside class="exp-tag exp-tag-order-cutoff-notice">` with `data-exp-tag="order_cutoff_notice"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail: `email/order_cutoff_notice.tpl`, static, no script and no form.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
