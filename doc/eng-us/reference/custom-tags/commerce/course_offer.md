# Course offer (`course_offer`)

A course with start date, length, level, free seats, price and a link to enrol.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `course_offer` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `mortarboard` |
| schema.org | `Course` (name ← title, description ← @content, url ← url) |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | yes |  | at most 120 characters |
| `organizer` | Organizer | text | no |  | at most 120 characters |
| `start` | Start | date | no |  |  |
| `duration` | Duration | text | no |  | at most 80 characters |
| `level` | Level | select | no | `beginner` | `beginner`, `intermediate`, `advanced` |
| `seats` | Seats available | number | no |  | 0 to 100000000 |
| `price` | Price | number | no |  | 0 to 1000000000 |
| `currency` | Currency | select | no | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |
| `url` | Link address | url | no |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="course_offer" custom:title="Spring sale" custom:price="49.90" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/course_offer.tpl`, root element `<article class="exp-tag exp-tag-course-offer">` with `data-exp-tag="course_offer"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<article>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
