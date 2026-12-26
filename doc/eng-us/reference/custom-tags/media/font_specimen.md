# Font specimen (`font_specimen`)

A sample of a font family in several sizes with its name.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `font_specimen` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | nothing (empty) |
| In the default set | no |
| Editor icon | `input-cursor-text` |
| JavaScript | no |
| Outputs | web |
| Search index | `name` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `font` | Font family | select | no | `sans` | `sans`, `serif`, `mono`, `display` |
| `name` | Name | text | no |  | at most 80 characters |
| `sample` | Sample text | text | no | `The quick brown fox jumps over the lazy dog.` | at most 200 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="font_specimen"></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/font_specimen.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
