# Photo essay (`photo_essay`)

A sequence of large images from a folder, each with its caption, told as a story.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `photo_essay` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `journal-richtext` |
| JavaScript | no |
| Outputs | web |
| schema.org | `ImageGallery` (JSON-LD) |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `folder` | Image folder | node | yes |  |  |
| `limit` | Number of items | number | no | `40` | 1 - 100 |
| `title` | Title | text | no |  | at most 200 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="photo_essay" custom:folder="123" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/photo_essay.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
