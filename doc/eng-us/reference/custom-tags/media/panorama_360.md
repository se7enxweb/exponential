# 360 panorama (`panorama_360`)

A wide or 360-degree panorama the reader pans by dragging, scrolling or with buttons.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `panorama_360` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | text and inline tags (the caption) |
| In the default set | no |
| Editor icon | `arrows-move` |
| JavaScript | yes, `exp-media-panorama.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail (own template) |
| schema.org | `ImageObject` (JSON-LD) |
| Search index | `alt` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `image` | Image | image (node) | yes |  |  |
| `alt` | Alternative text | text | no |  | at most 250 characters |
| `height` | Height | select | no | `medium` | `small`, `medium`, `large` |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="panorama_360" custom:image="123">Caption text</custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/panorama_360.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/panorama_360.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
