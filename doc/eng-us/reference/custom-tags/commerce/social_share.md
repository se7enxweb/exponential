# Social share links (`social_share`)

Links to share the page on social networks and by e-mail, with no trackers and no third-party scripts.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `social_share` |
| In the default set | yes |
| Inline | no |
| Contains | `none` |
| Icon | `share` |
| Script | `customtags/exp-share.js` (needs JavaScript) |
| Outputs | web, e-mail (fallback), print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `networks` | Networks (separated by ;) | text | no | `email;bluesky;linkedin;whatsapp` | `[a-z0-9_]+(;[a-z0-9_]+)*` |
| `url` | Link address | url | no |  |  |
| `share_text` | Text to share | text | no |  | at most 200 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="social_share" custom:url="https://www.example.com/offer"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/social_share.tpl`, root element `<nav class="exp-tag exp-tag-social-share">` with `data-exp-tag="social_share"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail and print: the shared fallback `customtag/fallback.tpl` (title and text).
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<nav>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
