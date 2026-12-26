# Customer service contact (`support_contact`)

How to reach customer service: phone, e-mail, opening hours and a contact page.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `support_contact` |
| In the default set | yes |
| Inline | no |
| Contains | `block` |
| Icon | `support_agent` |
| schema.org | `ContactPoint` (telephone ← phone, email ← email, hoursAvailable ← hours, url ← url) |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `phone` | Phone number | text | no |  | `\+?[0-9][0-9 ()/.-]{2,29}` |
| `email` | E-mail address | text | no |  | `[^@\s<>"]+@[^@\s<>"]+\.[a-z]{2,}` |
| `hours` | Opening hours | textarea | no |  | at most 400 characters |
| `url` | Link address | url | no |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="support_contact" custom:title="Spring sale" custom:phone="+49 40 123456" custom:email="shop@example.com" custom:hours="Mon to Fri 9:00 to 18:00" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/support_contact.tpl`, root element `<section class="exp-tag exp-tag-support-contact">` with `data-exp-tag="support_contact"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
