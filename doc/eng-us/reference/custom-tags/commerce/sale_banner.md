# Sale banner (`sale_banner`)

A banner for a sale with its discount, end date and a link to the offers.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `sale_banner` |
| In the default set | yes |
| Inline | no |
| Contains | `block` |
| Icon | `megaphone` |
| Script | `customtags/exp-countdown.js` (enhancement only, works without) |
| Outputs | web, e-mail (`email/sale_banner.tpl`), print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `headline` | Headline | text | yes |  | at most 160 characters |
| `subtitle` | Subtitle | text | no |  | at most 200 characters |
| `percent` | Discount in percent | number | no |  | 0 to 100 |
| `deadline` | Ends on | date | no |  |  |
| `image` | Image address | url | no |  | https |
| `alt` | Image description | text | no |  | at most 200 characters |
| `url` | Link address | url | no |  |  |
| `label` | Button text | text | no |  | at most 60 characters |
| `color` | Color | color | no |  | ColorTokens[] |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="sale_banner" custom:headline="Spring sale: 25 % off everything" custom:subtitle="For growing teams" custom:percent="25" custom:image="https://www.example.com/images/product.jpg" custom:alt="The product from the front" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/sale_banner.tpl`, root element `<section class="exp-tag exp-tag-sale-banner">` with `data-exp-tag="sale_banner"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail: `email/sale_banner.tpl`, static, no script and no form.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
