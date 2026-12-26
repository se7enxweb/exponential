# Photo credit (`photo_credit`)

A short credit line for a photo or other media, with an optional link to the creator.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `photo_credit` |
| Family | media |
| Since | 6.0.15 |
| Placement | inside a line of text (inline) |
| Content | nothing (empty) |
| In the default set | no |
| Editor icon | `person-badge` |
| JavaScript | no |
| Outputs | web |
| Search index | `name` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `name` | Photographer | text | yes |  | at most 120 characters |
| `url` | Link | address (URL) | no |  |  |
| `source` | Source address | text | no |  | at most 120 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph>A <custom name="photo_credit" custom:name="Example" custom:url="https://www.example.org/"></custom> inside a paragraph.</paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/photo_credit.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
