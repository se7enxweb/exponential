# Newsletter signup (`newsletter_signup`)

A sign-up form for a newsletter of the site, with a link to the full form in e-mail.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `newsletter_signup` |
| In the default set | yes |
| Inline | no |
| Contains | `block` |
| Icon | `envelope` |
| Outputs | web, e-mail (`email/newsletter_signup.tpl`), print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 120 characters |
| `text` | Text | textarea | no |  | at most 600 characters |
| `list` | Newsletter list ID | number | yes |  | 1 to 2147483647 |
| `url` | Link address | url | no |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="newsletter_signup" custom:title="Spring sale" custom:text="Sign up and get our best offers first." custom:list="108" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/newsletter_signup.tpl`, root element `<section class="exp-tag exp-tag-newsletter-signup">` with `data-exp-tag="newsletter_signup"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail: `email/newsletter_signup.tpl`, static, no script and no form.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<section>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
