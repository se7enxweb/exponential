# Stamp card (`stamp_card`)

A loyalty stamp card with the stamps collected and the stamps needed for the reward.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `stamp_card` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `clipboard2-check` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `stamps` | Stamps needed | number | no | `10` | 1 to 50 |
| `collected` | Stamps collected | number | no | `0` | 0 to 50 |
| `reward` | Reward | text | no |  | at most 200 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="stamp_card" custom:title="Spring sale"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/stamp_card.tpl`, root element `<section class="exp-tag exp-tag-stamp-card">` with `data-exp-tag="stamp_card"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
