# Call to action banner (`cta_banner`)

A wide banner that promotes a campaign, product or page, with image and button.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `cta_banner` |
| In the default set | yes |
| Inline | no |
| Contains | `block` |
| Icon | `megaphone` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `headline` | Headline | text | yes |  | at most 160 characters |
| `subtitle` | Subtitle | text | no |  | at most 200 characters |
| `image` | Image address | url | no |  | https |
| `alt` | Image description | text | no |  | at most 200 characters |
| `url` | Link address | url | no |  |  |
| `label` | Button text | text | no |  | at most 60 characters |
| `color` | Color | color | no |  | ColorTokens[] |
| `alignment` | Alignment | select | no | `start` | `start`, `center`, `end` |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="cta_banner" custom:headline="Spring sale: 25 % off everything" custom:subtitle="For growing teams" custom:image="https://www.example.com/images/product.jpg" custom:alt="The product from the front" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/cta_banner.tpl`, root element `<section class="exp-tag exp-tag-cta-banner">` with `data-exp-tag="cta_banner"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
