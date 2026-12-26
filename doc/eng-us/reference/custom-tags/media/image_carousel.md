# Image carousel (`image_carousel`)

A row of images from a folder that the reader moves through with buttons, swiping or the arrow keys.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `image_carousel` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | nothing (empty) |
| In the default set | yes |
| Editor icon | `view-stacked` |
| JavaScript | yes, `exp-media-slider.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail (own template) |
| schema.org | `ImageGallery` (JSON-LD) |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `folder` | Image folder | node | yes |  |  |
| `autoplay` | Play automatically | yes/no | no | `false` |  |
| `interval` | Seconds per slide | number | no | `6` | 3 - 30 |
| `dots` | Show position dots | yes/no | no | `true` |  |
| `limit` | Number of items | number | no | `12` | 1 - 100 |
| `title` | Title | text | no |  | at most 200 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="image_carousel" custom:folder="123" custom:title="Example"></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/image_carousel.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/image_carousel.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
