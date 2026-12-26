# Service card (`service_card`)

A service the business offers, with what it includes, the area served and a link.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `service_card` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `home_repair_service` |
| schema.org | `Service` (name ← name, description ← text, areaServed ← region, url ← url) |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `name` | Name | text | yes |  | at most 120 characters |
| `text` | Text | textarea | no |  | at most 600 characters |
| `region` | Region | text | no |  | at most 200 characters |
| `price` | Price | number | no |  | 0 to 1000000000 |
| `currency` | Currency | select | no | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |
| `url` | Link address | url | no |  |  |
| `label` | Button text | text | no |  | at most 60 characters |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="service_card" custom:name="Pro plan" custom:text="Sign up and get our best offers first." custom:region="Germany and Austria" custom:price="49.90" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/service_card.tpl`, root element `<article class="exp-tag exp-tag-service-card">` with `data-exp-tag="service_card"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<article>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
