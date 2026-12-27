# Press quote (`press_quote`)

A quote from a newspaper, magazine or review site, with source and link.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `press_quote` |
| In the default set | no |
| Inline | no |
| Contains | `none` |
| Icon | `chat-square-quote` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `quote` | Quote | textarea | yes |  | at most 800 characters |
| `source` | Source | text | yes |  | at most 120 characters |
| `date` | Date | date | no |  |  |
| `url` | Link address | url | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="press_quote" custom:quote="Delivery was fast and the support team was great." custom:source="Example Magazine" custom:url="https://www.example.com/offer"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/press_quote.tpl`, root element `<figure class="exp-tag exp-tag-press-quote">` with `data-exp-tag="press_quote"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<figure>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
