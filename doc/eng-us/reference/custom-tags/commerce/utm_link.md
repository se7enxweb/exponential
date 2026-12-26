# Campaign link (`utm_link`)

A link inside a sentence with campaign parameters (source, medium, name) added to its address.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `utm_link` |
| In the default set | no |
| Inline | yes |
| Contains | `inline` |
| Icon | `link` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `url` | Link address | url | yes |  |  |
| `utm_source` | Campaign source | text | yes |  | `[A-Za-z0-9_.-]{1,60}` |
| `utm_medium` | Campaign medium | text | yes |  | `[A-Za-z0-9_.-]{1,60}` |
| `utm_campaign` | Campaign name | text | yes |  | `[A-Za-z0-9_.-]{1,60}` |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<paragraph>Our price: <custom name="utm_link" custom:url="https://www.example.com/offer" custom:utm_source="newsletter" custom:utm_medium="email" custom:utm_campaign="spring">Text</custom></paragraph>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/utm_link.tpl`, root element `<span class="exp-tag exp-tag-utm-link">` with `data-exp-tag="utm_link"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<span>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
