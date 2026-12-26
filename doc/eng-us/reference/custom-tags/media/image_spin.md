# 360 product spin (`image_spin`)

An object turned around by dragging or with a slider, from a folder of photos taken in a circle.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `image_spin` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | nothing (empty) |
| In the default set | no |
| Editor icon | `arrow-repeat` |
| JavaScript | yes, `exp-media-scrub.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail (own template) |
| Search index | `alt` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `folder` | Frames folder | node | yes |  |  |
| `alt` | Alternative text | text | yes |  | at most 250 characters |
| `limit` | Number of items | number | no | `72` | 1 - 100 |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="image_spin" custom:folder="123" custom:alt="Example"></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/image_spin.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/image_spin.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
