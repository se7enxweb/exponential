# Holiday closure notice (`holiday_closure_notice`)

A notice that the shop or store is closed from one date to another.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `holiday_closure_notice` |
| In the default set | no |
| Inline | no |
| Contains | `inline` |
| Icon | `event_busy` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `start` | Start | date | yes |  |  |
| `end` | End | date | yes |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="holiday_closure_notice" custom:start="2027-03-31" custom:end="2027-03-31">Text</custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/holiday_closure_notice.tpl`, root element `<aside class="exp-tag exp-tag-holiday-closure-notice">` with `data-exp-tag="holiday_closure_notice"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
