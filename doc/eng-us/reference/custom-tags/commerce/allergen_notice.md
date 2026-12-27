# Allergen notice (`allergen_notice`)

The allergens a food contains, from the 14 that must be declared.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `allergen_notice` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `exclamation-triangle` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `allergens` | Allergens (separated by ;) | text | yes |  | `[a-z0-9_]+(;[a-z0-9_]+)*` |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="allergen_notice" custom:title="Spring sale" custom:allergens="gluten;milk;nuts"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/allergen_notice.tpl`, root element `<aside class="exp-tag exp-tag-allergen-notice">` with `data-exp-tag="allergen_notice"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<aside>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
