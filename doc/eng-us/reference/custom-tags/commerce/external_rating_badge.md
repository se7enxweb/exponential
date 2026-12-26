# Rating platform badge (`external_rating_badge`)

The rating on a review platform, as text with a link, without a widget of the platform.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `external_rating_badge` |
| In the default set | no |
| Inline | no |
| Contains | `none` |
| Icon | `star` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `platform` | Platform | text | yes |  | at most 80 characters |
| `rating` | Rating out of 5 | number | yes |  | 0 to 5 |
| `review_count` | Number of reviews | number | no |  | 0 to 100000000 |
| `url` | Link address | url | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="external_rating_badge" custom:platform="Example" custom:rating="4.5" custom:review_count="128" custom:url="https://www.example.com/offer"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/external_rating_badge.tpl`, root element `<div class="exp-tag exp-tag-external-rating-badge">` with `data-exp-tag="external_rating_badge"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<div>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
