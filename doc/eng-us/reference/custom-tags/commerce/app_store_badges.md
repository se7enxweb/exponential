# App promotion (`app_store_badges`)

A promotion for the mobile app with links to the App Store and Google Play, without store badges loaded from elsewhere.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `app_store_badges` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `install_mobile` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | yes |  | at most 120 characters |
| `text` | Text | textarea | no |  | at most 600 characters |
| `image` | Image address | url | no |  | https |
| `alt` | Image description | text | no |  | at most 200 characters |
| `app_store_url` | App Store address | url | no |  | https |
| `play_store_url` | Google Play address | url | no |  | https |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="app_store_badges" custom:title="Spring sale" custom:text="Sign up and get our best offers first." custom:image="https://www.example.com/images/product.jpg" custom:alt="The product from the front"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/app_store_badges.tpl`, root element `<section class="exp-tag exp-tag-app-store-badges">` with `data-exp-tag="app_store_badges"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
