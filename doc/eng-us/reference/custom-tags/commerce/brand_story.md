# Brand story (`brand_story`)

The story of a brand: where it comes from and what it stands for.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `brand_story` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `auto_stories` |
| schema.org | `Brand` (name ← name, image ← image, description ← @content) |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `name` | Name | text | yes |  | at most 120 characters |
| `image` | Image address | url | no |  | https |
| `alt` | Image description | text | no |  | at most 200 characters |
| `year` | Year | number | no |  | 1800 to 2200 |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="brand_story" custom:name="Pro plan" custom:image="https://www.example.com/images/product.jpg" custom:alt="The product from the front"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/brand_story.tpl`, root element `<section class="exp-tag exp-tag-brand-story">` with `data-exp-tag="brand_story"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
