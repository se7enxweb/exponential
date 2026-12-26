# Customer review (`customer_review`)

A review of a product or service by a customer, with rating, author and date.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `customer_review` |
| In the default set | yes |
| Inline | no |
| Contains | `block` |
| Icon | `reviews` |
| schema.org | `Review` (name ← title, reviewBody ← @content, author ← author) |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `rating` | Rating out of 5 | number | yes |  | 0 to 5 |
| `author` | Author | text | yes |  | at most 120 characters |
| `date` | Date | date | no |  |  |
| `item` | Reviewed product | text | no |  | at most 160 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="customer_review" custom:title="Spring sale" custom:rating="4.5" custom:author="A. Customer"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/customer_review.tpl`, root element `<article class="exp-tag exp-tag-customer-review">` with `data-exp-tag="customer_review"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<article>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
