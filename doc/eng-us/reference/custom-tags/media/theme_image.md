# Light and dark image (`theme_image`)

An image with a second version that is shown when the reader uses dark mode.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `theme_image` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | text and inline tags (the caption) |
| In the default set | no |
| Editor icon | `circle-half` |
| JavaScript | no |
| Outputs | web |
| Search index | `alt` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `image` | Image | image (node) | yes |  |  |
| `dark` | Dark mode image | image (node) | yes |  |  |
| `alt` | Alternative text | text | yes |  | at most 250 characters |
| `size` | Size | select | no | `large` | `small`, `medium`, `large`, `original` |
| `alignment` | Alignment | select | no | `center` | `center`, `left`, `right`, `wide`, `full` |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="theme_image" custom:image="123" custom:dark="123" custom:alt="Example">Caption text</custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/theme_image.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
