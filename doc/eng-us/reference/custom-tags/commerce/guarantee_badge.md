# Money-back guarantee (`guarantee_badge`)

A money-back guarantee for a number of days, with a link to its terms.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `guarantee_badge` |
| In the default set | yes |
| Inline | no |
| Contains | `inline` |
| Icon | `currency_exchange` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `days` | Days | number | yes | `30` | 0 to 3650 |
| `title` | Title | text | no |  | at most 120 characters |
| `terms_url` | Terms and conditions address | url | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="guarantee_badge" custom:days="30" custom:title="Spring sale" custom:terms_url="https://www.example.com/terms">Text</custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/guarantee_badge.tpl`, root element `<aside class="exp-tag exp-tag-guarantee-badge">` with `data-exp-tag="guarantee_badge"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
