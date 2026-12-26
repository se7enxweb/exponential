# Marketplace notice (`marketplace_notice`)

A notice that an item is sold and shipped by another seller, not by the shop itself.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `marketplace_notice` |
| In the default set | no |
| Inline | no |
| Contains | `inline` |
| Icon | `storefront` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `merchant` | Shop | text | yes |  | at most 120 characters |
| `url` | Link address | url | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="marketplace_notice" custom:merchant="Example" custom:url="https://www.example.com/offer">Text</custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/marketplace_notice.tpl`, root element `<aside class="exp-tag exp-tag-marketplace-notice">` with `data-exp-tag="marketplace_notice"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
