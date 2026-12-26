# Hotspot (`image_hotspot`)

One point on an image with hotspots, with a title and a note.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `image_hotspot` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `plus-lg` |
| JavaScript | no |
| Outputs | web |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `x` | Across (%) | number | yes | `50` | 0 - 100 |
| `y` | Down (%) | number | yes | `50` | 0 - 100 |
| `title` | Title | text | yes |  | at most 120 characters |
| `link` | Link | address (URL) | no |  |  |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="image_hotspot" custom:x="50" custom:y="50" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/image_hotspot.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
