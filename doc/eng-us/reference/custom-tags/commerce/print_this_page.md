# Print this page (`print_this_page`)

A button inside a sentence that opens the print dialog for the page.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `print_this_page` |
| In the default set | no |
| Inline | yes |
| Contains | `none` |
| Icon | `printer` |
| Script | `customtags/exp-print.js` (needs JavaScript) |
| Outputs | web, e-mail (fallback), print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<paragraph>Our price: <custom name="print_this_page" custom:label="Shop now"></custom></paragraph>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/print_this_page.tpl`, root element `<span class="exp-tag exp-tag-print-this-page">` with `data-exp-tag="print_this_page"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail and print: the shared fallback `customtag/fallback.tpl` (title and text).
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<span>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
