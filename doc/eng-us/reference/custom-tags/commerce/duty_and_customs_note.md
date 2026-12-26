# Duties and customs note (`duty_and_customs_note`)

A note on import duties and taxes for orders shipped abroad.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `duty_and_customs_note` |
| In the default set | no |
| Inline | no |
| Contains | `inline` |
| Icon | `public` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `region` | Region | text | no |  | at most 200 characters |
| `info_url` | More information address | url | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="duty_and_customs_note" custom:region="Germany and Austria" custom:info_url="https://www.example.com/info">Text</custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/duty_and_customs_note.tpl`, root element `<aside class="exp-tag exp-tag-duty-and-customs-note">` with `data-exp-tag="duty_and_customs_note"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
