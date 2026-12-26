# Award badge (`award_badge`)

An award or prize won by the company or product, with year and issuer.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `award_badge` |
| In the default set | no |
| Inline | no |
| Contains | `none` |
| Icon | `military_tech` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `name` | Name | text | yes |  | at most 120 characters |
| `year` | Year | number | no |  | 1800 to 2200 |
| `issuer` | Awarded by | text | no |  | at most 120 characters |
| `info_url` | More information address | url | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="award_badge" custom:name="Pro plan" custom:info_url="https://www.example.com/info"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/award_badge.tpl`, root element `<div class="exp-tag exp-tag-award-badge">` with `data-exp-tag="award_badge"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<div>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
