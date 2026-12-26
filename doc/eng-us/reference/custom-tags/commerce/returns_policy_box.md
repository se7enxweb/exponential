# Return policy (`returns_policy_box`)

How many days the reader has to return a product and whether returns are free.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `returns_policy_box` |
| In the default set | yes |
| Inline | no |
| Contains | `block` |
| Icon | `assignment_return` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `days` | Days | number | yes | `30` | 0 to 3650 |
| `free_returns` | Free returns | boolean | no | `false` |  |
| `info_url` | More information address | url | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="returns_policy_box" custom:title="Spring sale" custom:days="30" custom:info_url="https://www.example.com/info"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/returns_policy_box.tpl`, root element `<section class="exp-tag exp-tag-returns-policy-box">` with `data-exp-tag="returns_policy_box"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
