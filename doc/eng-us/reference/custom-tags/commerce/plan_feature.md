# Plan feature (`plan_feature`)

One feature of a plan, marked as included or not included.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `plan_feature` |
| In the default set | yes |
| Inline | no |
| Contains | `inline` |
| Icon | `check` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `included` | Included | boolean | no | `true` |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="plan_feature" custom:included="true">Text</custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/plan_feature.tpl`, root element `<p class="exp-tag exp-tag-plan-feature">` with `data-exp-tag="plan_feature"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<p>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
