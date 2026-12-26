# Video loop (`video_loop`)

A short silent video clip that loops like an animated image, with a pause button.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `video_loop` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | text and inline tags (the caption) |
| In the default set | no |
| Editor icon | `arrow-repeat` |
| JavaScript | yes, `exp-media-motion.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail and print: the static fallback |
| Search index | `alt` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `file` | Video file | node | yes |  |  |
| `poster` | Poster image | image (node) | yes |  |  |
| `alt` | Alternative text | text | yes |  | at most 250 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="video_loop" custom:file="123" custom:poster="123" custom:alt="Example">Caption text</custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/video_loop.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
