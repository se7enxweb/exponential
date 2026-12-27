# Editorial rating (`editorial_rating`)

The rating of a product by the editors, with an overall score and room for criteria.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `editorial_rating` |
| In the default set | no |
| Inline | no |
| Contains | `block` (`rating_criteria`, `pros_and_cons`) |
| Icon | `clipboard-check` |
| schema.org | `Review` (itemReviewed ← item, author ← author, datePublished ← date, reviewBody ← @content) |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `item` | Reviewed product | text | yes |  | at most 160 characters |
| `rating` | Rating out of 5 | number | yes |  | 0 to 5 |
| `author` | Author | text | no |  | at most 120 characters |
| `date` | Date | date | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="editorial_rating" custom:item="Example" custom:rating="4.5" custom:author="A. Customer"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/editorial_rating.tpl`, root element `<section class="exp-tag exp-tag-editorial-rating">` with `data-exp-tag="editorial_rating"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
