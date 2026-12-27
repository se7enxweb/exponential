# Click to call (`click_to_call`)

A phone number inside a sentence that starts a call when tapped.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `click_to_call` |
| In the default set | yes |
| Inline | yes |
| Contains | `inline` |
| Icon | `telephone` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `phone` | Phone number | text | yes |  | `\+?[0-9][0-9 ()/.-]{2,29}` |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<paragraph>Our price: <custom name="click_to_call" custom:phone="+49 40 123456">Text</custom></paragraph>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/click_to_call.tpl`, root element `<span class="exp-tag exp-tag-click-to-call">` with `data-exp-tag="click_to_call"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<span>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
