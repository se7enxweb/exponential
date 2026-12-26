# Static map (`static_map`)

A map picture from the media library with a link to the place on OpenStreetMap, with no third-party requests.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `static_map` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | text and inline tags (the caption) |
| In the default set | yes |
| Editor icon | `geo-alt` |
| JavaScript | no |
| Outputs | web |
| schema.org | `Place` (JSON-LD) |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `image` | Image | image (node) | yes |  |  |
| `latitude` | Latitude | number | yes | `0` | -90 - 90 |
| `longitude` | Longitude | number | yes | `0` | -180 - 180 |
| `zoom` | Zoom level | number | no | `14` | 1 - 19 |
| `title` | Title | text | yes |  | at most 200 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="static_map" custom:image="123" custom:latitude="0" custom:longitude="0" custom:title="Example">Caption text</custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/static_map.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
