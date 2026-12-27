# Price disclaimer (`price_disclaimer`)

A note that prices may have changed since a date, as used on comparison and affiliate pages.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `price_disclaimer` |
| In the default set | no |
| Inline | no |
| Contains | `inline` |
| Icon | `arrow-clockwise` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `date` | Date | date | yes |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="price_disclaimer" custom:date="2027-03-31">Text</custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/price_disclaimer.tpl`, root element `<aside class="exp-tag exp-tag-price-disclaimer">` with `data-exp-tag="price_disclaimer"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
