# Product safety information (`product_safety_notice`)

The manufacturer, its address and contact, and the safety warnings of a product, as EU product safety rules require.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `product_safety_notice` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `health_and_safety` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `manufacturer` | Manufacturer | text | yes |  | at most 200 characters |
| `address` | Address | textarea | no |  | at most 300 characters |
| `email` | E-mail address | text | no |  | `[^@\s<>"]+@[^@\s<>"]+\.[a-z]{2,}` |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="product_safety_notice" custom:title="Spring sale" custom:manufacturer="Example" custom:address="Example Street 1, 20095 Hamburg" custom:email="shop@example.com"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/product_safety_notice.tpl`, root element `<section class="exp-tag exp-tag-product-safety-notice">` with `data-exp-tag="product_safety_notice"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
