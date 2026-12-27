# Endorsement (`endorsement`)

A recommendation by an expert or known person, with photo and role.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `endorsement` |
| In the default set | no |
| Inline | no |
| Contains | `none` |
| Icon | `hand-thumbs-up` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `quote` | Quote | textarea | yes |  | at most 800 characters |
| `author` | Author | text | yes |  | at most 120 characters |
| `job_title` | Job title | text | no |  | at most 120 characters |
| `image` | Image address | url | no |  | https |
| `alt` | Image description | text | no |  | at most 200 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="endorsement" custom:quote="Delivery was fast and the support team was great." custom:author="A. Customer" custom:job_title="Head of purchasing" custom:image="https://www.example.com/images/product.jpg" custom:alt="The product from the front"></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/endorsement.tpl`, root element `<figure class="exp-tag exp-tag-endorsement">` with `data-exp-tag="endorsement"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<figure>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
