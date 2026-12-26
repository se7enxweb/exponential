# Affiliate program invitation (`affiliate_program_cta`)

An invitation to join the affiliate program with the commission and a link to apply.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `affiliate_program_cta` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `handshake` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | yes |  | at most 120 characters |
| `commission` | Commission in percent | number | no |  | 0 to 100 |
| `text` | Text | textarea | no |  | at most 600 characters |
| `url` | Link address | url | yes |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="affiliate_program_cta" custom:title="Spring sale" custom:text="Sign up and get our best offers first." custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/affiliate_program_cta.tpl`, root element `<section class="exp-tag exp-tag-affiliate-program-cta">` with `data-exp-tag="affiliate_program_cta"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
