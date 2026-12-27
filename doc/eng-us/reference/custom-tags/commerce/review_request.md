# Review request (`review_request`)

A request to the customer to review a product they bought, with a link to the review form.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `review_request` |
| In the default set | no |
| Inline | no |
| Contains | `inline` |
| Icon | `pencil-square` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `url` | Link address | url | yes |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="review_request" custom:title="Spring sale" custom:url="https://www.example.com/offer" custom:label="Shop now">Text</custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/review_request.tpl`, root element `<aside class="exp-tag exp-tag-review-request">` with `data-exp-tag="review_request"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
