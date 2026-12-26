# Energy performance certificate (`energy_certificate`)

The energy performance of a building as real estate ads must state: class, demand and certificate type.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `energy_certificate` |
| In the default set | no |
| Inline | no |
| Contains | `none` |
| Icon | `energy_savings_leaf` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `building_class` | Energy class of the building | select | yes | `a_plus` | `a_plus`, `a`, `b`, `c`, `d`, `e`, `f`, `g`, `h` |
| `energy_value` | Energy demand in kWh/(m²·a) | number | no |  | 0 to 1000 |
| `year` | Year | number | no |  | 1800 to 2200 |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="energy_certificate" custom:building_class="a_plus"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/energy_certificate.tpl`, root element `<div class="exp-tag exp-tag-energy-certificate">` with `data-exp-tag="energy_certificate"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<div>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
