# Bulk order inquiry (`bulk_order_inquiry`)

An invitation to ask for prices of large quantities, from a minimum quantity.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `bulk_order_inquiry` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `inventory_2` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `quantity` | Quantity | number | no | `1` | 1 to 10000 |
| `email` | E-mail address | text | no |  | `[^@\s<>"]+@[^@\s<>"]+\.[a-z]{2,}` |
| `url` | Link address | url | no |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="bulk_order_inquiry" custom:title="Spring sale" custom:email="shop@example.com" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/bulk_order_inquiry.tpl`, root element `<section class="exp-tag exp-tag-bulk-order-inquiry">` with `data-exp-tag="bulk_order_inquiry"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
