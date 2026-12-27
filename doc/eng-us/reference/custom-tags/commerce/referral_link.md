# Referral offer (`referral_link`)

A refer-a-friend offer with the reward and a personal code to copy.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `referral_link` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `person-plus` |
| Script | `customtags/exp-copy-text.js` (enhancement only, works without) |
| Outputs | web, e-mail (`email/referral_link.tpl`), print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | yes |  | at most 120 characters |
| `reward` | Reward | text | no |  | at most 200 characters |
| `code` | Code | text | no |  | at most 40 characters; `[A-Za-z0-9_-]{1,40}` |
| `url` | Link address | url | no |  |  |
| `label` | Button text | text | no |  | at most 60 characters |
| `terms_url` | Terms and conditions address | url | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="referral_link" custom:title="Spring sale" custom:code="SPRING25" custom:url="https://www.example.com/offer" custom:label="Shop now" custom:terms_url="https://www.example.com/terms"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/referral_link.tpl`, root element `<section class="exp-tag exp-tag-referral-link">` with `data-exp-tag="referral_link"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail: `email/referral_link.tpl`, static, no script and no form.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
