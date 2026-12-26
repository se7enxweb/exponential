# Product reviews (`product_reviews`)

A list of customer reviews of a product, with the average rating on top.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `product_reviews` |
| In the default set | yes |
| Inline | no |
| Contains | `block` (`customer_review`) |
| Icon | `reviews` |
| schema.org | `AggregateRating` (ratingValue ← rating, reviewCount ← review_count) |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `rating` | Rating out of 5 | number | no |  | 0 to 5 |
| `review_count` | Number of reviews | number | no |  | 0 to 100000000 |
| `url` | Link address | url | no |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="product_reviews" custom:title="Spring sale" custom:rating="4.5" custom:review_count="128" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/product_reviews.tpl`, root element `<section class="exp-tag exp-tag-product-reviews">` with `data-exp-tag="product_reviews"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
