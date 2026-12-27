# Charity registration number (`charity_registration_number`)

The registration number of a charity and the register it is listed in.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `charity_registration_number` |
| In the default set | no |
| Inline | no |
| Contains | `none` |
| Icon | `award` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `registration` | Registration number | text | yes |  | at most 60 characters |
| `register` | Register | text | no |  | at most 160 characters |
| `info_url` | More information address | url | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="charity_registration_number" custom:registration="Example" custom:info_url="https://www.example.com/info"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/charity_registration_number.tpl`, root element `<aside class="exp-tag exp-tag-charity-registration-number">` with `data-exp-tag="charity_registration_number"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
