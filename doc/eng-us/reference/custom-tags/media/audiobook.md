# Audiobook (`audiobook`)

An audiobook with its author, narrator, duration, cover and a sample to listen to.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `audiobook` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `book` |
| JavaScript | no |
| Outputs | web |
| schema.org | `Audiobook` (JSON-LD) |
| Search index | `title`, `author`, `narrator` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | yes |  | at most 200 characters |
| `author` | Author | text | yes |  | at most 200 characters |
| `narrator` | Narrator | text | no |  | at most 200 characters |
| `duration` | Duration | text | no |  | at most 12 characters; format checked |
| `image` | Cover image | image (node) | no |  |  |
| `file` | Audio file | node | no |  |  |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="audiobook" custom:title="Example" custom:author="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/audiobook.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
