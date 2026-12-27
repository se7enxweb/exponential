# Book now button (`book_now_button`)

A button that leads to booking a room, table, ticket or service, with an optional price from.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `book_now_button` |
| In the default set | no |
| Inline | no |
| Contains | `none` |
| Icon | `calendar-event` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `url` | Link address | url | yes |  |  |
| `label` | Button text | text | no |  | at most 60 characters |
| `price` | Price | number | no |  | 0 to 1000000000 |
| `currency` | Currency | select | no | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="book_now_button" custom:url="https://www.example.com/offer" custom:label="Shop now" custom:price="49.90"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/book_now_button.tpl`, root element `<div class="exp-tag exp-tag-book-now-button">` with `data-exp-tag="book_now_button"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<div>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
