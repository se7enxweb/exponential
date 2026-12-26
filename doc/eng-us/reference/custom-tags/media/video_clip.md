# Video clip (`video_clip`)

A part of a longer video file, from a start time to an end time.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `video_clip` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `film` |
| JavaScript | yes, `exp-media-time.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail (own template) |
| schema.org | `Clip` (JSON-LD) |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `file` | Video file | node | yes |  |  |
| `title` | Title | text | yes |  | at most 200 characters |
| `poster` | Poster image | image (node) | no |  |  |
| `captions` | Captions | node | no |  |  |
| `start` | Start at (seconds) | number | yes | `0` | 0 - 86400 |
| `end` | End at (seconds) | number | no |  | 1 - 86400 |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="video_clip" custom:file="123" custom:title="Example" custom:start="0"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/video_clip.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/video_clip.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
