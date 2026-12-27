# Hazard warning (`dangerous_goods_warning`)

The signal word and hazard statements of a dangerous product.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `dangerous_goods_warning` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `exclamation-octagon` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `signal_word` | Signal word | select | no | `danger` | `danger`, `warning` |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="dangerous_goods_warning" custom:signal_word="danger"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/dangerous_goods_warning.tpl`, root element `<aside class="exp-tag exp-tag-dangerous-goods-warning">` with `data-exp-tag="dangerous_goods_warning"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
