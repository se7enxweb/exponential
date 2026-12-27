# Product recall notice (`product_recall_notice`)

A recall of a product with the affected items, what to do and a hotline.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `product_recall_notice` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `exclamation-octagon` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | yes |  | at most 120 characters |
| `date` | Date | date | no |  |  |
| `phone` | Phone number | text | no |  | `\+?[0-9][0-9 ()/.-]{2,29}` |
| `info_url` | More information address | url | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="product_recall_notice" custom:title="Spring sale" custom:phone="+49 40 123456" custom:info_url="https://www.example.com/info"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/product_recall_notice.tpl`, root element `<section class="exp-tag exp-tag-product-recall-notice">` with `data-exp-tag="product_recall_notice"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
