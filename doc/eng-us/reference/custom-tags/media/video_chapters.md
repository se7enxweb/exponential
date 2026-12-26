# Video with chapters (`video_chapters`)

A video file with a list of chapters that jump to their place in the video.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `video_chapters` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | nothing (empty) |
| In the default set | no |
| Editor icon | `list-ul` |
| JavaScript | yes, `exp-media-time.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail (own template) |
| schema.org | `VideoObject` (JSON-LD) |
| Search index | `title`, `chapters` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `file` | Video file | node | yes |  |  |
| `title` | Title | text | yes |  | at most 200 characters |
| `poster` | Poster image | image (node) | no |  |  |
| `captions` | Captions | node | no |  |  |
| `chapters` | Chapters | multi-line text | yes |  | at most 4000 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="video_chapters" custom:file="123" custom:title="Example" custom:chapters="0:00 Intro"></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/video_chapters.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/video_chapters.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
