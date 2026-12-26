# Agent commission notice (`commission_notice`)

The commission a buyer or tenant pays to the estate agent.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `commission_notice` |
| In the default set | no |
| Inline | no |
| Contains | `inline` |
| Icon | `percent` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `commission` | Commission in percent | number | yes |  | 0 to 100 |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="commission_notice" custom:commission="1">Text</custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/commission_notice.tpl`, root element `<aside class="exp-tag exp-tag-commission-notice">` with `data-exp-tag="commission_notice"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
