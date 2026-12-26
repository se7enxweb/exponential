# Partner badge (`partner_badge`)

A badge that shows an official partnership and its level.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `partner_badge` |
| In the default set | no |
| Inline | no |
| Contains | `none` |
| Icon | `handshake` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `partner` | Partner | text | yes |  | at most 120 characters |
| `tier` | Tier | select | no | `bronze` | `bronze`, `silver`, `gold`, `platinum` |
| `info_url` | More information address | url | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="partner_badge" custom:partner="Example" custom:info_url="https://www.example.com/info"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/partner_badge.tpl`, root element `<div class="exp-tag exp-tag-partner-badge">` with `data-exp-tag="partner_badge"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<div>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
