# Product rating (`product_rating_summary`)

The average rating of a product with the number of reviews and a link to them.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `product_rating_summary` |
| In the default set | yes |
| Inline | no |
| Contains | `none` |
| Icon | `star` |
| schema.org | `AggregateRating` (ratingValue ← rating, reviewCount ← review_count) |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `rating` | Rating out of 5 | number | yes |  | 0 to 5 |
| `review_count` | Number of reviews | number | no |  | 0 to 100000000 |
| `url` | Link address | url | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="product_rating_summary" custom:rating="4.5" custom:review_count="128" custom:url="https://www.example.com/offer"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/product_rating_summary.tpl`, root element `<div class="exp-tag exp-tag-product-rating-summary">` with `data-exp-tag="product_rating_summary"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<div>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
