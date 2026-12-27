# Lightbox image (`lightbox_image`)

A small image that opens large in a lightbox, with its caption.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `lightbox_image` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | text and inline tags (the caption) |
| In the default set | yes |
| Editor icon | `image` |
| JavaScript | yes, `exp-media-lightbox.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail and print: the static fallback |
| schema.org | `ImageObject` (JSON-LD) |
| Search index | `alt` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `image` | Image | image (node) | yes |  |  |
| `alt` | Alternative text | text | no |  | at most 250 characters |
| `size` | Size | select | no | `medium` | `small`, `medium`, `large` |
| `alignment` | Alignment | select | no | `center` | `center`, `left`, `right`, `wide`, `full` |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="lightbox_image" custom:image="123">Caption text</custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/lightbox_image.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
