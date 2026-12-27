# Net promoter score (`nps_score`)

The net promoter score of a company with the number of responses and the date.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `nps_score` |
| In the default set | no |
| Inline | no |
| Contains | `none` |
| Icon | `speedometer2` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `score` | Score | number | yes |  | -100 to 100 |
| `responses` | Responses | number | no |  | 0 to 100000000 |
| `date` | Date | date | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="nps_score" custom:score="-100"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/nps_score.tpl`, root element `<div class="exp-tag exp-tag-nps-score">` with `data-exp-tag="nps_score"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<div>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
