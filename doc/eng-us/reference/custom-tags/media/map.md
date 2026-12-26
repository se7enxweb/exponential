# Map (`map`)

A place on OpenStreetMap or Google Maps that loads only after the reader chose to, with a link that always works.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `map` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | yes |
| Editor icon | `geo-alt` |
| JavaScript | yes, `exp-consent-facade.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail (own template) |
| Consent | `map` |
| schema.org | `Place` (JSON-LD) |
| Search index | `title`, `address` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `latitude` | Latitude | number | yes | `0` | -90 - 90 |
| `longitude` | Longitude | number | yes | `0` | -180 - 180 |
| `address` | Address | text | no |  | at most 250 characters |
| `zoom` | Zoom level | number | no | `14` | 1 - 19 |
| `provider` | Service | select | no | `openstreetmap` | `openstreetmap`, `google_maps` |
| `title` | Title | text | yes |  | at most 200 characters |
| `poster` | Preview image (e-mail) | image (node) | no |  |  |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="map" custom:latitude="0" custom:longitude="0" custom:provider="openstreetmap" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Privacy

Nothing is loaded from OpenStreetMap when the page loads; the frame loads only after the reader chose to. The link always works. The service's hosts have to be in `[CustomTagSettings] ConsentFrameHosts[]`.

## Accessibility

The placeholder names the service in text; the load button is a real button and the link always works. The loaded frame gets the title as its accessible name.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/map.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/map.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
