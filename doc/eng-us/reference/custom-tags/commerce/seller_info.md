# Seller information (`seller_info`)

The seller of a marketplace offer with rating, location and a link to the seller.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `seller_info` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `storefront` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `name` | Name | text | yes |  | at most 120 characters |
| `rating` | Rating out of 5 | number | no |  | 0 to 5 |
| `review_count` | Number of reviews | number | no |  | 0 to 100000000 |
| `location` | Location | text | no |  | at most 200 characters |
| `url` | Link address | url | no |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="seller_info" custom:name="Pro plan" custom:rating="4.5" custom:review_count="128" custom:location="Hamburg" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/seller_info.tpl`, root element `<aside class="exp-tag exp-tag-seller-info">` with `data-exp-tag="seller_info"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
