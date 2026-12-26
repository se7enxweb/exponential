# Menu item (`menu_item`)

A dish or drink on a menu with its price, description and allergens.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `menu_item` |
| In the default set | no |
| Inline | no |
| Contains | `none` |
| Icon | `restaurant_menu` |
| schema.org | `MenuItem` (name ← name, description ← text) |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `name` | Name | text | yes |  | at most 120 characters |
| `text` | Text | textarea | no |  | at most 600 characters |
| `price` | Price | number | no |  | 0 to 1000000000 |
| `currency` | Currency | select | no | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |
| `allergens` | Allergens (separated by ;) | text | no |  | `[a-z0-9_]+(;[a-z0-9_]+)*` |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="menu_item" custom:name="Pro plan" custom:text="Sign up and get our best offers first." custom:price="49.90" custom:allergens="gluten;milk;nuts"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/menu_item.tpl`, root element `<div class="exp-tag exp-tag-menu-item">` with `data-exp-tag="menu_item"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<div>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
