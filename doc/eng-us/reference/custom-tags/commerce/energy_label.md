# Energy label (`energy_label`)

The EU energy efficiency class of a product with a link to the product data sheet.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `energy_label` |
| In the default set | no |
| Inline | no |
| Contains | `none` |
| Icon | `lightning-charge` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `energy_class` | Energy efficiency class | select | yes | `a` | `a`, `b`, `c`, `d`, `e`, `f`, `g` |
| `info_url` | More information address | url | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="energy_label" custom:energy_class="a" custom:info_url="https://www.example.com/info"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/energy_label.tpl`, root element `<div class="exp-tag exp-tag-energy-label">` with `data-exp-tag="energy_label"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<div>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
