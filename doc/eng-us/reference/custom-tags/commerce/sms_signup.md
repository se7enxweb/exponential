# Text message signup (`sms_signup`)

How to sign up for text message offers: the keyword to send and the short number.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `sms_signup` |
| In the default set | no |
| Inline | no |
| Contains | `inline` |
| Icon | `chat-left-dots` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `keyword` | Keyword | text | yes |  | at most 30 characters |
| `short_code` | Short number | text | yes |  | `[0-9]{3,8}` |
| `terms_url` | Terms and conditions address | url | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="sms_signup" custom:keyword="Example" custom:short_code="Example" custom:terms_url="https://www.example.com/terms">Text</custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/sms_signup.tpl`, root element `<aside class="exp-tag exp-tag-sms-signup">` with `data-exp-tag="sms_signup"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
