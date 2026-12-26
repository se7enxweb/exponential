# Delivery area (`delivery_area`)

Where the shop delivers, inside a notice.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `delivery_area` |
| In the default set | no |
| Inline | no |
| Contains | `inline` |
| Icon | `map` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `region` | Region | text | yes |  | at most 200 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="delivery_area" custom:region="Germany and Austria">Text</custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/delivery_area.tpl`, root element `<aside class="exp-tag exp-tag-delivery-area">` with `data-exp-tag="delivery_area"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
