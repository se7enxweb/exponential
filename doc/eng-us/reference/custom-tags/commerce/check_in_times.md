# Check-in and check-out times (`check_in_times`)

When guests can check in and must check out.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `check_in_times` |
| In the default set | no |
| Inline | no |
| Contains | `inline` |
| Icon | `schedule` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `check_in` | Check-in from | text | yes |  | at most 40 characters |
| `check_out` | Check-out until | text | yes |  | at most 40 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="check_in_times" custom:check_in="Example" custom:check_out="Example">Text</custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/check_in_times.tpl`, root element `<aside class="exp-tag exp-tag-check-in-times">` with `data-exp-tag="check_in_times"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
