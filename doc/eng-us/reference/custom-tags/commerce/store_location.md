# Store location (`store_location`)

A store with its address, phone, opening hours and a link to directions.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `store_location` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `geo-alt` |
| schema.org | `Store` (name ← name, address ← address, telephone ← phone, openingHours ← hours, url ← url) |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `name` | Name | text | yes |  | at most 120 characters |
| `address` | Address | textarea | yes |  | at most 300 characters |
| `phone` | Phone number | text | no |  | `\+?[0-9][0-9 ()/.-]{2,29}` |
| `hours` | Opening hours | textarea | no |  | at most 400 characters |
| `url` | Link address | url | no |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="store_location" custom:name="Pro plan" custom:address="Example Street 1, 20095 Hamburg" custom:phone="+49 40 123456" custom:hours="Mon to Fri 9:00 to 18:00" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/store_location.tpl`, root element `<section class="exp-tag exp-tag-store-location">` with `data-exp-tag="store_location"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
