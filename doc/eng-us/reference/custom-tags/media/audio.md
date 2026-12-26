# Audio player (`audio`)

An audio file from the media library with a player, a title and a link to its transcript.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `audio` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | yes |
| Editor icon | `file-earmark-music` |
| JavaScript | no |
| Outputs | web, e-mail (own template) |
| schema.org | `AudioObject` (JSON-LD) |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `file` | Audio file | node | yes |  |  |
| `title` | Title | text | yes |  | at most 200 characters |
| `transcript` | Transcript | node | no |  |  |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="audio" custom:file="123" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/audio.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/audio.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
