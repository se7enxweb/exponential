# Deep zoom image (`deep_zoom_image`)

A large image the reader zooms into and pans around, for maps, plans and artworks.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `deep_zoom_image` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | text and inline tags (the caption) |
| In the default set | no |
| Editor icon | `search` |
| JavaScript | yes, `exp-media-panorama.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail (own template) |
| Search index | `alt` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `image` | Image | image (node) | yes |  |  |
| `alt` | Alternative text | text | yes |  | at most 250 characters |
| `height` | Height | select | no | `medium` | `small`, `medium`, `large` |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="deep_zoom_image" custom:image="123" custom:alt="Example">Caption text</custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/deep_zoom_image.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/deep_zoom_image.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
