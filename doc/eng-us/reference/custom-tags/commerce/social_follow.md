# Social follow links (`social_follow`)

Links to the organization's profiles on social networks.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `social_follow` |
| In the default set | yes |
| Inline | no |
| Contains | `none` |
| Icon | `person-plus` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `mastodon` | Mastodon profile | url | no |  | https |
| `bluesky` | Bluesky profile | url | no |  | https |
| `linkedin` | LinkedIn profile | url | no |  | https |
| `instagram` | Instagram profile | url | no |  | https |
| `youtube` | YouTube channel | url | no |  | https |
| `facebook` | Facebook page | url | no |  | https |
| `github` | GitHub profile | url | no |  | https |
| `pixelfed` | Pixelfed profile | url | no |  | https |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="social_follow" custom:title="Spring sale" custom:mastodon="https://mastodon.social/@example" custom:bluesky="https://bsky.app/profile/example.com"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/social_follow.tpl`, root element `<nav class="exp-tag exp-tag-social-follow">` with `data-exp-tag="social_follow"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<nav>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
