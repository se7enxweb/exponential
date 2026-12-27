# Webinar registration (`webinar_signup`)

An online event with date, time and length, and a link to register.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `webinar_signup` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `camera-video` |
| schema.org | `Event` (name ← title, startDate ← date, url ← url, description ← @content) |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | yes |  | at most 120 characters |
| `date` | Date | date | yes |  |  |
| `time` | Time | text | no |  | at most 40 characters |
| `duration` | Duration | text | no |  | at most 80 characters |
| `organizer` | Organizer | text | no |  | at most 120 characters |
| `url` | Link address | url | yes |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="webinar_signup" custom:title="Spring sale" custom:date="2027-03-31" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/webinar_signup.tpl`, root element `<section class="exp-tag exp-tag-webinar-signup">` with `data-exp-tag="webinar_signup"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
