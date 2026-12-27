# Image mosaic (`image_mosaic`)

A collage of images from a folder in a fixed pattern of large and small tiles.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `image_mosaic` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | nothing (empty) |
| In the default set | no |
| Editor icon | `collection` |
| JavaScript | no |
| Outputs | web |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `folder` | Image folder | node | yes |  |  |
| `pattern` | Pattern | select | no | `one_two` | `one_two`, `two_one`, `one_three`, `quad` |
| `title` | Title | text | no |  | at most 200 characters |
| `limit` | Number of items | number | no | `24` | 1 - 100 |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="image_mosaic" custom:folder="123" custom:title="Example"></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/image_mosaic.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
