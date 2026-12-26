# Inline image (`icon_image`)

A small image from the media library inside a line of text, decorative or with a text alternative.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `icon_image` |
| Family | media |
| Since | 6.0.15 |
| Placement | inside a line of text (inline) |
| Content | nothing (empty) |
| In the default set | no |
| Editor icon | `card-image` |
| JavaScript | no |
| Outputs | web |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `image` | Image | image (node) | yes |  |  |
| `alt` | Alternative text | text | no |  | at most 120 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph>A <custom name="icon_image" custom:image="123"></custom> inside a paragraph.</paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/icon_image.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
