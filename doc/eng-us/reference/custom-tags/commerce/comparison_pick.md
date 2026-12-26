# Comparison award (`comparison_pick`)

An editorial award in a comparison, such as best overall or best value, inside a sentence.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `comparison_pick` |
| In the default set | no |
| Inline | yes |
| Contains | `none` |
| Icon | `emoji_events` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `pick` | Award | select | no | `best_overall` | `best_overall`, `best_value`, `budget_pick`, `premium_pick`, `editors_choice` |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<paragraph>Our price: <custom name="comparison_pick" custom:pick="best_overall"></custom></paragraph>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/comparison_pick.tpl`, root element `<span class="exp-tag exp-tag-comparison-pick">` with `data-exp-tag="comparison_pick"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<span>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
