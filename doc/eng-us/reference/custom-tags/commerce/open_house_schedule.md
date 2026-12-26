# Open house (`open_house_schedule`)

A viewing date of a property with time, address and a link to register.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `open_house_schedule` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `meeting_room` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `date` | Date | date | yes |  |  |
| `time` | Time | text | no |  | at most 40 characters |
| `address` | Address | textarea | yes |  | at most 300 characters |
| `url` | Link address | url | no |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="open_house_schedule" custom:title="Spring sale" custom:date="2027-03-31" custom:address="Example Street 1, 20095 Hamburg" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/open_house_schedule.tpl`, root element `<aside class="exp-tag exp-tag-open-house-schedule">` with `data-exp-tag="open_house_schedule"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
