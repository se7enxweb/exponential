# Sticky call to action bar (`sticky_cta_bar`)

A bar with a call to action that stays at the bottom or top of the screen while the reader scrolls, until closed.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `sticky_cta_bar` |
| In the default set | no |
| Inline | no |
| Contains | `inline` |
| Icon | `pin-angle` |
| Script | `customtags/exp-dismiss.js` (enhancement only, works without) |
| Outputs | web, e-mail (`email/sticky_cta_bar.tpl`), print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `position` | Position | select | no | `bottom` | `bottom`, `top` |
| `color` | Color | color | no |  | ColorTokens[] |
| `url` | Link address | url | no |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="sticky_cta_bar" custom:url="https://www.example.com/offer" custom:label="Shop now">Text</custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/sticky_cta_bar.tpl`, root element `<aside class="exp-tag exp-tag-sticky-cta-bar">` with `data-exp-tag="sticky_cta_bar"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail: `email/sticky_cta_bar.tpl`, static, no script and no form.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
