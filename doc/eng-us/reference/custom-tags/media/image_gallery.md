# Image gallery (`image_gallery`)

A grid of images from a folder or from the images placed inside it, opened large in a lightbox.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `image_gallery` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | yes |
| Editor icon | `images` |
| JavaScript | yes, `exp-media-lightbox.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail (own template) |
| schema.org | `ImageGallery` (JSON-LD) |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `folder` | Image folder | node | no |  |  |
| `columns` | Columns | select | no | `3` | `2`, `3`, `4`, `5`, `6` |
| `layout` | Layout | select | no | `grid` | `grid`, `masonry`, `justified` |
| `lightbox` | Open in a lightbox | yes/no | no | `true` |  |
| `crop` | Crop to the same shape | yes/no | no | `true` |  |
| `limit` | Number of items | number | no | `24` | 1 - 100 |
| `title` | Title | text | no |  | at most 200 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="image_gallery" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/image_gallery.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/image_gallery.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
