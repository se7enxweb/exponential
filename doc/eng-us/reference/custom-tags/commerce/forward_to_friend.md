# Forward to a friend (`forward_to_friend`)

A link in a newsletter that lets the reader recommend it to someone else.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `forward_to_friend` |
| In the default set | no |
| Inline | no |
| Contains | `none` |
| Icon | `forward_to_inbox` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `url` | Link address | url | yes |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="forward_to_friend" custom:url="https://www.example.com/offer" custom:label="Shop now"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/forward_to_friend.tpl`, root element `<p class="exp-tag exp-tag-forward-to-friend">` with `data-exp-tag="forward_to_friend"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<p>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
