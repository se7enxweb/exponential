# Giveaway (`contest_entry`)

A contest or sweepstakes with its prize, closing date and terms of participation.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `contest_entry` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `emoji_events` |
| Script | `customtags/exp-countdown.js` (enhancement only, works without) |
| Outputs | web, e-mail (`email/contest_entry.tpl`), print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | yes |  | at most 120 characters |
| `prize` | Prize | text | no |  | at most 200 characters |
| `deadline` | Ends on | date | yes |  |  |
| `terms_url` | Terms and conditions address | url | yes |  |  |
| `url` | Link address | url | no |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="contest_entry" custom:title="Spring sale" custom:deadline="2027-03-31" custom:terms_url="https://www.example.com/terms" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/contest_entry.tpl`, root element `<section class="exp-tag exp-tag-contest-entry">` with `data-exp-tag="contest_entry"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail: `email/contest_entry.tpl`, static, no script and no form.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
