# Payment methods (`payment_methods`)

The payment methods the shop accepts, as a list of names.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `payment_methods` |
| In the default set | yes |
| Inline | no |
| Contains | `none` |
| Icon | `credit-card` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `methods` | Payment methods (separated by ;) | text | yes | `card;paypal;sepa;invoice` | `[a-z0-9_]+(;[a-z0-9_]+)*` |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="payment_methods" custom:title="Spring sale" custom:methods="card;paypal;sepa;invoice"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/payment_methods.tpl`, root element `<section class="exp-tag exp-tag-payment-methods">` with `data-exp-tag="payment_methods"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
