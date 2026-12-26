# World clock (`world_clock`)

The current local time of a place in another time zone.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `world_clock` |
| Family | media |
| Since | 6.0.15 |
| Placement | inside a line of text (inline) |
| Content | nothing (empty) |
| In the default set | no |
| Editor icon | `clock` |
| JavaScript | yes, `exp-media-clock.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail and print: the static fallback |
| Search index | `label` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `timezone` | Time zone | text | yes | `UTC` | at most 60 characters; format checked |
| `label` | Name | text | no |  | at most 80 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph>A <custom name="world_clock" custom:timezone="UTC"></custom> inside a paragraph.</paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/world_clock.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
