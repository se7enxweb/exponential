# Press mentions (`as_seen_in`)

A list of publications that wrote about the company, often titled "As seen in".

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `as_seen_in` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `newspaper` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="as_seen_in" custom:title="Spring sale"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/as_seen_in.tpl`, root element `<section class="exp-tag exp-tag-as-seen-in">` with `data-exp-tag="as_seen_in"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
