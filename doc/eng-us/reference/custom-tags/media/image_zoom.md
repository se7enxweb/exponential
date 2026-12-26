# Zoomable image (`image_zoom`)

An image with a magnifier that shows details when the reader points at it or presses a button.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `image_zoom` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | text and inline tags (the caption) |
| In the default set | no |
| Editor icon | `search` |
| JavaScript | yes, `exp-image-zoom.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail and print: the static fallback |
| Search index | `alt` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `image` | Image | image (node) | yes |  |  |
| `alt` | Alternative text | text | no |  | at most 250 characters |
| `zoom` | Zoom factor | number | no | `2` | 1.5 - 5 |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="image_zoom" custom:image="123">Caption text</custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/image_zoom.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
