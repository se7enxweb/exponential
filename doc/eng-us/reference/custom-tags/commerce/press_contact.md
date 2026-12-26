# Press contact (`press_contact`)

The contact for journalists: name, phone and e-mail.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `press_contact` |
| In the default set | no |
| Inline | no |
| Contains | `none` |
| Icon | `contact_mail` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `name` | Name | text | yes |  | at most 120 characters |
| `job_title` | Job title | text | no |  | at most 120 characters |
| `phone` | Phone number | text | no |  | `\+?[0-9][0-9 ()/.-]{2,29}` |
| `email` | E-mail address | text | no |  | `[^@\s<>"]+@[^@\s<>"]+\.[a-z]{2,}` |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="press_contact" custom:name="Pro plan" custom:job_title="Head of purchasing" custom:phone="+49 40 123456" custom:email="shop@example.com"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/press_contact.tpl`, root element `<aside class="exp-tag exp-tag-press-contact">` with `data-exp-tag="press_contact"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
