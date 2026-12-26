# Radio show (`radio_show`)

A radio show with its station, host, airtime, picture and a link to listen.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `radio_show` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `megaphone` |
| JavaScript | no |
| Outputs | web |
| schema.org | `RadioSeries` (JSON-LD) |
| Search index | `title`, `station`, `host` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | yes |  | at most 200 characters |
| `station` | Station | text | yes |  | at most 120 characters |
| `host` | Host | text | no |  | at most 200 characters |
| `airtime` | Airtime | text | no |  | at most 120 characters |
| `url` | Show address | address (URL) | no |  | https only |
| `image` | Image | image (node) | no |  |  |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="radio_show" custom:title="Example" custom:station="Example" custom:url="https://www.example.org/"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/radio_show.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
