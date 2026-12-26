# Chat link (`chat_link`)

A link inside a sentence that opens a chat on WhatsApp, Signal, Telegram or by text message, with no tracking script.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `chat_link` |
| In the default set | no |
| Inline | yes |
| Contains | `inline` |
| Icon | `chat` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `service` | Messaging service | select | no | `whatsapp` | `whatsapp`, `signal`, `sms`, `telegram` |
| `number` | Phone number with country code, digits only | text | no |  | `[0-9]{6,15}` |
| `handle` | User name | text | no |  | `[A-Za-z0-9_]{3,40}` |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<paragraph>Our price: <custom name="chat_link" custom:number="+4940123456">Text</custom></paragraph>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/chat_link.tpl`, root element `<span class="exp-tag exp-tag-chat-link">` with `data-exp-tag="chat_link"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<span>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
