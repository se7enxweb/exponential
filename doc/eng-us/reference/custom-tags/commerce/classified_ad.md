# Classified ad (`classified_ad`)

A small ad with item, price, condition, location and contact.

A tag of the custom tag library, family **commerce** (commerce and marketing), since 6.0.15. The format is the [custom tag definition reference](../../custom-tag-definition.md); every tag of the family is in the [overview](README.md).

| Property | Value |
| --- | --- |
| Id | `classified_ad` |
| In the default set | no |
| Inline | no |
| Contains | `block` |
| Icon | `sell` |
| Outputs | web, e-mail, print, feed, api |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | yes |  | at most 120 characters |
| `price` | Price | number | no |  | 0 to 1000000000 |
| `currency` | Currency | select | no | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |
| `condition` | Condition | select | no | `new` | `new`, `used`, `refurbished` |
| `location` | Location | text | no |  | at most 200 characters |
| `phone` | Phone number | text | no |  | `\+?[0-9][0-9 ()/.-]{2,29}` |
| `email` | E-mail address | text | no |  | `[^@\s<>"]+@[^@\s<>"]+\.[a-z]{2,}` |
| `date` | Date | date | no |  |  |

## Example

The tag as the editor stores it in the XML text (ezxmltext):

```xml
<custom name="classified_ad" custom:title="Spring sale" custom:price="49.90" custom:location="Hamburg" custom:phone="+49 40 123456" custom:email="shop@example.com"><paragraph>Text of the tag.</paragraph></custom>
```

## Output

- Web: `design/standard/templates/content/datatype/view/ezxmltags/classified_ad.tpl`, root element `<article class="exp-tag exp-tag-classified-ad">` with `data-exp-tag="classified_ad"`; styles from `stylesheets/customtags/commerce.css` on the design tokens, light and dark mode.
- E-mail, print, feeds: the same template without scripts or style sheet links.
- Every value is escaped for its context; addresses only with allowed schemes.

## Accessibility

Native elements (`<article>`), a title names the region through `aria-labelledby`, visible focus ring, targets of at least 24 × 24 pixels, WCAG 2.2 AA contrast in light and dark mode, no motion under `prefers-reduced-motion`. Meaning never depends on color alone.
