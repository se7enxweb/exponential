# Sound clip (`sound_clip`)

A short sound inside a line of text, played with a small button.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `sound_clip` |
| Family | media |
| Since | 6.0.15 |
| Placement | inside a line of text (inline) |
| Content | text only |
| In the default set | no |
| Editor icon | `play-fill` |
| JavaScript | yes, `exp-media-audio.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail and print: the static fallback |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `file` | Audio file | node | yes |  |  |
| `label` | Label for screen readers | text | yes |  | at most 120 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph>A <custom name="sound_clip" custom:file="123" custom:label="Example">Text</custom> inside a paragraph.</paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/sound_clip.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
