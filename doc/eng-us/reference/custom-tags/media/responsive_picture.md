# Art-directed picture (`responsive_picture`)

An image with a different crop or picture for small screens.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `responsive_picture` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | text and inline tags (the caption) |
| In the default set | no |
| Editor icon | `phone-flip` |
| JavaScript | no |
| Outputs | web |
| Search index | `alt` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `image` | Image | image (node) | yes |  |  |
| `small` | Small screen image | image (node) | yes |  |  |
| `alt` | Alternative text | text | yes |  | at most 250 characters |
| `alignment` | Alignment | select | no | `center` | `center`, `left`, `right`, `wide`, `full` |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="responsive_picture" custom:image="123" custom:small="123" custom:alt="Example">Caption text</custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/responsive_picture.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
