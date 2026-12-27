# Pros and cons (`pros_and_cons`)

The advantages and disadvantages of a product or option in two lists.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `pros_and_cons` |
| In the default set | yes |
| Inline | no |
| Contains | `block` |
| Icon | `plus-slash-minus` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `pros` | Pros (separated by ;) | textarea | yes |  | at most 1000 characters |
| `cons` | Cons (separated by ;) | textarea | yes |  | at most 1000 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="pros_and_cons" custom:title="Spring sale" custom:pros="Light;Quiet;Long battery life" custom:cons="Expensive;Few colors"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/pros_and_cons.tpl`, root element `<section class="exp-tag exp-tag-pros-and-cons">` with `data-exp-tag="pros_and_cons"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
