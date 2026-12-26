# Shipping delay notice (`shipping_delay_notice`)

A notice that orders ship later than usual, for example before holidays.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `shipping_delay_notice` |
| In the default set | no |
| Inline | no |
| Contains | `inline` |
| Icon | `running_with_errors` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `days` | Days | number | no |  | 0 to 3650 |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="shipping_delay_notice" custom:days="30">Text</custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/shipping_delay_notice.tpl`, root element `<aside class="exp-tag exp-tag-shipping-delay-notice">` with `data-exp-tag="shipping_delay_notice"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
