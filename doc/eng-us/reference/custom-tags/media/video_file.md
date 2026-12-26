# Video file (`video_file`)

A video file from the media library with a poster image and captions, played in the browser.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `video_file` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | yes |
| Editor icon | `film` |
| JavaScript | no |
| Outputs | web, e-mail (own template) |
| schema.org | `VideoObject` (JSON-LD) |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `file` | Video file | node | yes |  |  |
| `title` | Title | text | yes |  | at most 200 characters |
| `poster` | Poster image | image (node) | no |  |  |
| `captions` | Captions | node | no |  |  |
| `loop` | Loop | yes/no | no | `false` |  |
| `muted` | Muted | yes/no | no | `false` |  |
| `start` | Start at (seconds) | number | no |  | 0 - 86400 |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="video_file" custom:file="123" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/video_file.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/video_file.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
