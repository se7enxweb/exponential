# Weather map (`weather_widget`)

A live weather map around a place from Windy, loaded only after the reader chose to.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `weather_widget` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `sun` |
| JavaScript | yes, `exp-consent-facade.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail (own template) |
| Consent | `weather` |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `latitude` | Latitude | number | yes | `0` | -90 - 90 |
| `longitude` | Longitude | number | yes | `0` | -180 - 180 |
| `zoom` | Zoom level | number | no | `7` | 3 - 11 |
| `layer` | Layer | select | no | `wind` | `wind`, `rain`, `temp`, `clouds` |
| `title` | Title | text | yes |  | at most 200 characters |
| `poster` | Preview image (e-mail) | image (node) | no |  |  |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="weather_widget" custom:latitude="0" custom:longitude="0" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Privacy

Nothing is loaded from Windy when the page loads; the frame loads only after the reader chose to. The link always works. The service's hosts have to be in `[CustomTagSettings] ConsentFrameHosts[]`.

## Accessibility

The placeholder names the service in text; the load button is a real button and the link always works. The loaded frame gets the title as its accessible name.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/weather_widget.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/weather_widget.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
