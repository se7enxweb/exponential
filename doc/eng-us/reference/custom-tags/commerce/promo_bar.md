# Promotion bar (`promo_bar`)

A slim bar at the top of the page with a short promotion that the reader can close.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `promo_bar` |
| In the default set | yes |
| Inline | no |
| Contains | `inline` |
| Icon | `megaphone` |
| Script | `customtags/exp-dismiss.js` (enhancement only, works without) |
| Outputs | web, e-mail (`email/promo_bar.tpl`), print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `url` | Link address | url | no |  |  |
| `label` | Button text | text | no |  | at most 60 characters |
| `color` | Color | color | no |  | ColorTokens[] |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="promo_bar" custom:url="https://www.example.com/offer" custom:label="Shop now">Text</custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/promo_bar.tpl`, root element `<aside class="exp-tag exp-tag-promo-bar">` with `data-exp-tag="promo_bar"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail: `email/promo_bar.tpl`, static, no script and no form.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
