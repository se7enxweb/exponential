# Sender address (`sender_address`)

The postal address of the sender that marketing e-mails must show.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `sender_address` |
| In the default set | no |
| Inline | no |
| Contains | `none` |
| Icon | `house-door` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `company` | Company | text | yes |  | at most 120 characters |
| `address` | Address | textarea | yes |  | at most 300 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="sender_address" custom:company="Example Ltd" custom:address="Example Street 1, 20095 Hamburg"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/sender_address.tpl`, root element `<div class="exp-tag exp-tag-sender-address">` with `data-exp-tag="sender_address"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<div>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
