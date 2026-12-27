# Feature comparison (`feature_comparison`)

Two options side by side, such as us and them, each with a name and a short text.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `feature_comparison` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `arrow-left-right` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `left_name` | First option | text | yes |  | at most 120 characters |
| `left_text` | Text of the first option | textarea | no |  | at most 600 characters |
| `right_name` | Second option | text | yes |  | at most 120 characters |
| `right_text` | Text of the second option | textarea | no |  | at most 600 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="feature_comparison" custom:title="Spring sale" custom:left_name="Example" custom:right_name="Example"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/feature_comparison.tpl`, root element `<section class="exp-tag exp-tag-feature-comparison">` with `data-exp-tag="feature_comparison"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
