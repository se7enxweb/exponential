# File attachment (`file_attachment`)

A file from the media library with its type, size and a download link.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `file_attachment` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | nothing (empty) |
| In the default set | yes |
| Editor icon | `file-earmark-arrow-down` |
| JavaScript | no |
| Outputs | web |
| schema.org | `DigitalDocument` (JSON-LD) |
| Search index | `label` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `file` | File | node | yes |  |  |
| `label` | Title | text | no |  | at most 200 characters |
| `show_size` | Show size | yes/no | no | `true` |  |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="file_attachment" custom:file="123"></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/file_attachment.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
