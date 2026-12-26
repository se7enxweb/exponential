# Rating criterion (`rating_criteria`)

One criterion of an editorial rating with its score.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `rating_criteria` |
| In the default set | no |
| Inline | no |
| Contains | `inline` |
| Icon | `star_half` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `name` | Name | text | yes |  | at most 120 characters |
| `rating` | Rating out of 5 | number | yes |  | 0 to 5 |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="rating_criteria" custom:name="Pro plan" custom:rating="4.5">Text</custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/rating_criteria.tpl`, root element `<div class="exp-tag exp-tag-rating-criteria">` with `data-exp-tag="rating_criteria"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<div>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
