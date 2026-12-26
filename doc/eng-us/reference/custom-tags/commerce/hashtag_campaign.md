# Campaign hashtag (`hashtag_campaign`)

The hashtag of a campaign inside a sentence, optionally linked.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `hashtag_campaign` |
| In the default set | no |
| Inline | yes |
| Contains | `none` |
| Icon | `tag` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `hashtag` | Hashtag | text | yes |  | `#?[A-Za-z0-9_]{1,60}` |
| `url` | Link address | url | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<paragraph>Our price: <custom name="hashtag_campaign" custom:hashtag="SpringSale" custom:url="https://www.example.com/offer"></custom></paragraph>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/hashtag_campaign.tpl`, root element `<span class="exp-tag exp-tag-hashtag-campaign">` with `data-exp-tag="hashtag_campaign"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<span>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
