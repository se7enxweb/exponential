# Advertising disclosure (`ad_disclosure`)

A clear notice that content is advertising, sponsored, contains affiliate links or was a gift.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `ad_disclosure` |
| In the default set | yes |
| Inline | no |
| Contains | `inline` |
| Icon | `megaphone` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `kind` | Kind | select | no | `advertising` | `advertising`, `sponsored`, `affiliate`, `gifted`, `partnership` |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="ad_disclosure" custom:kind="advertising">Text</custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/ad_disclosure.tpl`, root element `<aside class="exp-tag exp-tag-ad-disclosure">` with `data-exp-tag="ad_disclosure"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
