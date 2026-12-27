# Feedback prompt (`customer_feedback_prompt`)

A short question such as "Was this helpful?" with a yes and a no link.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `customer_feedback_prompt` |
| In the default set | no |
| Inline | no |
| Contains | `none` |
| Icon | `hand-thumbs-up` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `question` | Question | text | yes |  | at most 200 characters |
| `yes_url` | Address for yes | url | yes |  |  |
| `no_url` | Address for no | url | yes |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="customer_feedback_prompt" custom:question="Was this page helpful?" custom:yes_url="https://www.example.com/" custom:no_url="https://www.example.com/"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/customer_feedback_prompt.tpl`, root element `<aside class="exp-tag exp-tag-customer-feedback-prompt">` with `data-exp-tag="customer_feedback_prompt"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
