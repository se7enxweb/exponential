# Sign language video (`sign_language_video`)

A video file with a sign language interpreter video shown beside it and kept in step.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `sign_language_video` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | nothing (empty) |
| In the default set | no |
| Editor icon | `people` |
| JavaScript | yes, `exp-media-sync.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail (own template) |
| schema.org | `VideoObject` (JSON-LD) |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `file` | Video file | node | yes |  |  |
| `sign` | Sign language video | node | yes |  |  |
| `title` | Title | text | yes |  | at most 200 characters |
| `poster` | Poster image | image (node) | no |  |  |
| `captions` | Captions | node | no |  |  |
| `language` | Language | text | no |  | at most 35 characters; format checked |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="sign_language_video" custom:file="123" custom:sign="123" custom:title="Example"></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/sign_language_video.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/sign_language_video.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
