# Trust badge (`trust_badge`)

A badge for secure payment, encryption, a certificate or a guarantee, with a link to the details.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `trust_badge` |
| In the default set | yes |
| Inline | no |
| Contains | `none` |
| Icon | `patch-check` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `kind` | Kind | select | no | `secure_payment` | `secure_payment`, `encrypted`, `verified_shop`, `certified`, `guarantee`, `privacy` |
| `text` | Text | textarea | no |  | at most 600 characters |
| `info_url` | More information address | url | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="trust_badge" custom:text="Sign up and get our best offers first." custom:info_url="https://www.example.com/info"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/trust_badge.tpl`, root element `<div class="exp-tag exp-tag-trust-badge">` with `data-exp-tag="trust_badge"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<div>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
