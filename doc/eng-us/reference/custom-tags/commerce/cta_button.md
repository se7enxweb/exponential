# Call to action button (`cta_button`)

A single prominent button that links to the next step.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `cta_button` |
| In the default set | yes |
| Inline | no |
| Contains | `none` |
| Icon | `smart_button` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `url` | Link address | url | yes |  |  |
| `label` | Button text | text | yes |  | at most 60 characters |
| `emphasis` | Emphasis | select | no | `primary` | `primary`, `secondary`, `outline` |
| `size` | Size | select | no | `medium` | `medium`, `small`, `large` |
| `alignment` | Alignment | select | no | `start` | `start`, `center`, `end` |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="cta_button" custom:url="https://www.example.com/offer" custom:label="Shop now"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/cta_button.tpl`, root element `<p class="exp-tag exp-tag-cta-button">` with `data-exp-tag="cta_button"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<p>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
