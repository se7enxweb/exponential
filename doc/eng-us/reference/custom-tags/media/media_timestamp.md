# Media timestamp (`media_timestamp`)

A time in the text, such as 12:30, that jumps to that moment in a video or audio player on the page.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `media_timestamp` |
| Family | media |
| Since | 6.0.15 |
| Placement | inside a line of text (inline) |
| Content | text only |
| In the default set | no |
| Editor icon | `clock` |
| JavaScript | yes, `exp-media-time.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail and print: the static fallback |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `time` | Time (seconds) | number | yes | `0` | 0 - 86400 |
| `target` | Target media | text | no |  | at most 80 characters; format checked |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph>A <custom name="media_timestamp" custom:time="0">Text</custom> inside a paragraph.</paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/media_timestamp.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
