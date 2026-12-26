# Embedded page (`iframe_embed`)

A page from a site the administrator allowed, in a frame that loads only after the reader chose to.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `iframe_embed` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `display` |
| JavaScript | yes, `exp-consent-facade.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail (own template) |
| Consent | `frame` |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `url` | Page address | address (URL) | yes |  | https only |
| `title` | Title | text | yes |  | at most 200 characters |
| `poster` | Preview image (e-mail) | image (node) | no |  |  |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="iframe_embed" custom:url="https://www.example.org/" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Privacy

Nothing is loaded from None when the page loads; the frame loads only after the reader chose to. The link always works. The service's hosts have to be in `[CustomTagSettings] ConsentFrameHosts[]`.

## Accessibility

The placeholder names the service in text; the load button is a real button and the link always works. The loaded frame gets the title as its accessible name.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/iframe_embed.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/iframe_embed.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
