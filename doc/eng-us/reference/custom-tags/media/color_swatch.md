# Color swatch (`color_swatch`)

A color sample with its name and value, inside the text.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `color_swatch` |
| Family | media |
| Since | 6.0.15 |
| Placement | inside a line of text (inline) |
| Content | nothing (empty) |
| In the default set | no |
| Editor icon | `palette` |
| JavaScript | yes, `exp-media-swatch.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail and print: the static fallback |
| Search index | `name`, `value` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `value` | Value | text | yes | `#1d4ed8` | at most 7 characters; format checked |
| `name` | Name | text | no |  | at most 60 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph>A <custom name="color_swatch" custom:value="#1d4ed8"></custom> inside a paragraph.</paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/color_swatch.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
