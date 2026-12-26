# Video pop-up (`video_popup`)

A poster image with a play button that opens a video file in a dialog.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `video_popup` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | text and inline tags (the caption) |
| In the default set | no |
| Editor icon | `play-fill` |
| JavaScript | yes, `exp-media-lightbox.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail (own template) |
| schema.org | `VideoObject` (JSON-LD) |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `file` | Video file | node | yes |  |  |
| `poster` | Poster image | image (node) | yes |  |  |
| `title` | Title | text | yes |  | at most 200 characters |
| `captions` | Captions | node | no |  |  |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="video_popup" custom:file="123" custom:poster="123" custom:title="Example">Caption text</custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/video_popup.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/video_popup.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
