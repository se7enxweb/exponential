# Cancel contract button (`cancel_contract_button`)

The button that leads to cancelling a contract online, as consumer law requires.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `cancel_contract_button` |
| In the default set | no |
| Inline | no |
| Contains | `none` |
| Icon | `x-circle` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `url` | Link address | url | yes |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="cancel_contract_button" custom:url="https://www.example.com/offer" custom:label="Shop now"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/cancel_contract_button.tpl`, root element `<p class="exp-tag exp-tag-cancel-contract-button">` with `data-exp-tag="cancel_contract_button"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<p>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
