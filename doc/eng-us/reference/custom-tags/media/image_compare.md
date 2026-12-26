# Image comparison (`image_compare`)

Two images of the same view, before and after, compared with a slider.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `image_compare` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | text and inline tags (the caption) |
| In the default set | yes |
| Editor icon | `circle-half` |
| JavaScript | yes, `exp-image-compare.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail (own template) |
| Search index | `before_label`, `after_label` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `before` | Before image | image (node) | yes |  |  |
| `after` | After image | image (node) | yes |  |  |
| `before_label` | Before label | text | no | `Before` | at most 40 characters |
| `after_label` | After label | text | no | `After` | at most 40 characters |
| `orientation` | Direction | select | no | `horizontal` | `horizontal`, `vertical` |
| `start` | Start position (%) | number | no | `50` | 0 - 100 |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="image_compare" custom:before="123" custom:after="123">Caption text</custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/image_compare.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/image_compare.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
