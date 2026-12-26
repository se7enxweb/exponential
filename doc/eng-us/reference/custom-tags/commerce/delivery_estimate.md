# Delivery estimate (`delivery_estimate`)

The expected delivery time in working days inside a sentence.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `delivery_estimate` |
| In the default set | yes |
| Inline | yes |
| Contains | `none` |
| Icon | `schedule` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `min_days` | Fewest days | number | yes |  | 0 to 365 |
| `max_days` | Most days | number | yes |  | 0 to 365 |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<paragraph>Our price: <custom name="delivery_estimate" custom:min_days="1" custom:max_days="1"></custom></paragraph>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/delivery_estimate.tpl`, root element `<span class="exp-tag exp-tag-delivery-estimate">` with `data-exp-tag="delivery_estimate"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<span>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
