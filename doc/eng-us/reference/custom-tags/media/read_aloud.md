# Read aloud (`read_aloud`)

A button that reads the text inside the tag aloud with the browser voice.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `read_aloud` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `megaphone` |
| JavaScript | yes, `exp-media-read-aloud.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail and print: the static fallback |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `language` | Language | text | no |  | at most 35 characters; format checked |
| `rate` | Voice speed | number | no | `1` | 0.5 - 2 |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="read_aloud"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/read_aloud.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
