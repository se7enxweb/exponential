# Same-day delivery (`same_day_delivery`)

A note that orders placed before a time arrive the same day, in a region.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `same_day_delivery` |
| In the default set | no |
| Inline | no |
| Contains | `inline` |
| Icon | `local_shipping` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `cutoff` | Order by | text | yes |  | at most 40 characters |
| `region` | Region | text | no |  | at most 200 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="same_day_delivery" custom:cutoff="Example" custom:region="Germany and Austria">Text</custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/same_day_delivery.tpl`, root element `<aside class="exp-tag exp-tag-same-day-delivery">` with `data-exp-tag="same_day_delivery"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
