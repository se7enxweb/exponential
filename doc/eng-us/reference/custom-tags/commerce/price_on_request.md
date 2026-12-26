# Price on request (`price_on_request`)

A "price on request" note inside a sentence that links to the inquiry.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `price_on_request` |
| In the default set | no |
| Inline | yes |
| Contains | `none` |
| Icon | `contact_support` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `url` | Link address | url | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<paragraph>Our price: <custom name="price_on_request" custom:url="https://www.example.com/offer"></custom></paragraph>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/price_on_request.tpl`, root element `<span class="exp-tag exp-tag-price-on-request">` with `data-exp-tag="price_on_request"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<span>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
