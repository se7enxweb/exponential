# Color palette (`palette`)

A row of color swatches that shows a color palette.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `palette` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | text and inline tags (the caption) |
| In the default set | no |
| Editor icon | `palette` |
| JavaScript | no |
| Outputs | web |
| Allowed child tags | [`color_swatch`](color_swatch.md) |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 200 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="palette" custom:title="Example"><custom name="color_swatch" custom:value="#1d4ed8"></custom></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/palette.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
