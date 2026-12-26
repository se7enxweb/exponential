# Unsubscribe notice (`unsubscribe_notice`)

The unsubscribe line of a newsletter with the link to unsubscribe.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `unsubscribe_notice` |
| In the default set | no |
| Inline | no |
| Contains | `inline` |
| Icon | `unsubscribe` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `url` | Link address | url | yes |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="unsubscribe_notice" custom:url="https://www.example.com/offer" custom:label="Shop now">Text</custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/unsubscribe_notice.tpl`, root element `<aside class="exp-tag exp-tag-unsubscribe-notice">` with `data-exp-tag="unsubscribe_notice"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
