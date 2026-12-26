# Image with hotspots (`image_hotspots`)

An image with numbered points that open a short note when chosen.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `image_hotspots` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `geo-alt` |
| JavaScript | yes, `exp-image-hotspots.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail (own template) |
| Allowed child tags | [`image_hotspot`](image_hotspot.md) |
| Search index | `title`, `alt` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `image` | Image | image (node) | yes |  |  |
| `alt` | Alternative text | text | no |  | at most 250 characters |
| `title` | Title | text | no |  | at most 200 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="image_hotspots" custom:image="123" custom:title="Example"><custom name="image_hotspot" custom:x="50" custom:y="50" custom:title="Example"><paragraph>Text.</paragraph></custom></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/image_hotspots.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/image_hotspots.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
