# Buy X get Y offer (`buy_x_get_y`)

A quantity offer such as buy two, get one free.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `buy_x_get_y` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `redeem` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `buy` | Items to buy | number | yes |  | 1 to 1000 |
| `get` | Items free | number | yes |  | 1 to 1000 |
| `terms_url` | Terms and conditions address | url | no |  |  |
| `url` | Link address | url | no |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="buy_x_get_y" custom:title="Spring sale" custom:buy="1" custom:get="1" custom:terms_url="https://www.example.com/terms" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/buy_x_get_y.tpl`, root element `<aside class="exp-tag exp-tag-buy-x-get-y">` with `data-exp-tag="buy_x_get_y"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
