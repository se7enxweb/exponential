# Social proof figure (`social_proof_stat`)

One figure that shows trust, such as the number of customers, with a caption.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `social_proof_stat` |
| In the default set | no |
| Inline | no |
| Contains | `none` |
| Icon | `groups` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `value` | Number | number | yes |  | 0 to 1000000000000 |
| `suffix` | Suffix | text | no |  | at most 20 characters |
| `caption` | Caption | text | yes |  | at most 160 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="social_proof_stat" custom:value="1" custom:caption="Example"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/social_proof_stat.tpl`, root element `<div class="exp-tag exp-tag-social-proof-stat">` with `data-exp-tag="social_proof_stat"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<div>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
