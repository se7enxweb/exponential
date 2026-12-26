# Happy hour (`happy_hour`)

A daily time with lower prices, with the times and the discount.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `happy_hour` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `local_bar` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `time` | Time | text | yes |  | at most 40 characters |
| `percent` | Discount in percent | number | no |  | 0 to 100 |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="happy_hour" custom:title="Spring sale" custom:time="Example" custom:percent="25"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/happy_hour.tpl`, root element `<aside class="exp-tag exp-tag-happy-hour">` with `data-exp-tag="happy_hour"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
