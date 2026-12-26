# Age restriction notice (`age_restriction_notice`)

A notice that a product is sold only to people of a minimum age.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `age_restriction_notice` |
| In the default set | no |
| Inline | no |
| Contains | `inline` |
| Icon | `no_adult_content` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `age` | Minimum age | number | yes | `18` | 0 to 21 |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="age_restriction_notice" custom:age="18">Text</custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/age_restriction_notice.tpl`, root element `<aside class="exp-tag exp-tag-age-restriction-notice">` with `data-exp-tag="age_restriction_notice"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
