# Image time-lapse (`image_timelapse`)

Photos of the same place over time from a folder, moved through with a time slider.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `image_timelapse` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | nothing (empty) |
| In the default set | no |
| Editor icon | `clock-history` |
| JavaScript | yes, `exp-media-scrub.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail (own template) |
| Search index | `title`, `alt` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `folder` | Image folder | node | yes |  |  |
| `alt` | Alternative text | text | yes |  | at most 250 characters |
| `limit` | Number of items | number | no | `60` | 1 - 100 |
| `title` | Title | text | no |  | at most 200 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="image_timelapse" custom:folder="123" custom:alt="Example" custom:title="Example"></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/image_timelapse.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/image_timelapse.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
