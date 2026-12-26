# Store hours (`store_hours_cta`)

The opening hours of a store, with a note on holidays.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `store_hours_cta` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `schedule` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `hours` | Opening hours | textarea | yes |  | at most 400 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="store_hours_cta" custom:title="Spring sale" custom:hours="Mon to Fri 9:00 to 18:00"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/store_hours_cta.tpl`, root element `<section class="exp-tag exp-tag-store-hours-cta">` with `data-exp-tag="store_hours_cta"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
