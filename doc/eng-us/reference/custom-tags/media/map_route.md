# Route map (`map_route`)

Directions from one place to another on Google Maps, loaded only after the reader chose to.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `map_route` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `signpost-split` |
| JavaScript | yes, `exp-consent-facade.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail (own template) |
| Consent | `route` |
| Search index | `title`, `from`, `to` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `from` | From | text | yes |  | at most 250 characters |
| `to` | To | text | yes |  | at most 250 characters |
| `mode` | Travel mode | select | no | `driving` | `driving`, `walking`, `cycling`, `transit` |
| `title` | Title | text | yes |  | at most 200 characters |
| `poster` | Preview image (e-mail) | image (node) | no |  |  |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="map_route" custom:from="Example" custom:to="Example" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Privacy

Nothing is loaded from Google Maps when the page loads; the frame loads only after the reader chose to. The link always works. The service's hosts have to be in `[CustomTagSettings] ConsentFrameHosts[]`.

## Accessibility

The placeholder names the service in text; the load button is a real button and the link always works. The loaded frame gets the title as its accessible name.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/map_route.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/map_route.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
