# Loyalty tier (`loyalty_tier`)

A tier of a loyalty program with its benefits.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `loyalty_tier` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `workspace_premium` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `tier` | Tier | select | yes | `bronze` | `bronze`, `silver`, `gold`, `platinum` |
| `title` | Title | text | no |  | at most 120 characters |
| `points` | Points | number | no |  | 0 to 100000000 |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="loyalty_tier" custom:tier="bronze" custom:title="Spring sale" custom:points="250"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/loyalty_tier.tpl`, root element `<section class="exp-tag exp-tag-loyalty-tier">` with `data-exp-tag="loyalty_tier"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
