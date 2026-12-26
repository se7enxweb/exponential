# Icon (`icon`)

An icon from the icon set of the site, decorative or with a label for screen readers.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `icon` |
| Family | media |
| Since | 6.0.15 |
| Placement | inside a line of text (inline) |
| Content | nothing (empty) |
| In the default set | yes |
| Editor icon | `star` |
| JavaScript | no |
| Outputs | web |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `name` | Icon name | text | yes | `star` | at most 60 characters; format checked |
| `label` | Label for screen readers | text | no |  | at most 120 characters |
| `size` | Size | select | no | `text` | `text`, `large`, `huge` |
| `color` | Color | color token | no |  |  |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph>A <custom name="icon" custom:name="star"></custom> inside a paragraph.</paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/icon.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
