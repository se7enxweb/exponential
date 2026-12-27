# Call to action (`cta`)

A headline with a short text and one or two buttons that ask the reader to act.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `cta` |
| In the default set | yes |
| Inline | no |
| Contains | `block` |
| Icon | `hand-index` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `headline` | Headline | text | yes |  | at most 160 characters |
| `text` | Text | textarea | no |  | at most 600 characters |
| `url` | Link address | url | yes |  |  |
| `label` | Button text | text | no |  | at most 60 characters |
| `secondary_url` | Second link address | url | no |  |  |
| `secondary_label` | Second button text | text | no |  | at most 60 characters |
| `color` | Color | color | no |  | ColorTokens[] |
| `alignment` | Alignment | select | no | `start` | `start`, `center`, `end` |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="cta" custom:headline="Spring sale: 25 % off everything" custom:text="Sign up and get our best offers first." custom:url="https://www.example.com/offer" custom:label="Shop now" custom:secondary_url="https://www.example.com/details" custom:secondary_label="Details"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/cta.tpl`, root element `<section class="exp-tag exp-tag-cta">` with `data-exp-tag="cta"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
