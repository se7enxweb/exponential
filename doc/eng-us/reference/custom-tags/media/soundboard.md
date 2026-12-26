# Soundboard (`soundboard`)

A grid of buttons that each play one of the sounds in a folder.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `soundboard` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | nothing (empty) |
| In the default set | no |
| Editor icon | `grip-vertical` |
| JavaScript | yes, `exp-media-audio.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail (own template) |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `folder` | Folder | node | yes |  |  |
| `limit` | Number of items | number | no | `24` | 1 - 100 |
| `title` | Title | text | no |  | at most 200 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="soundboard" custom:folder="123" custom:title="Example"></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/soundboard.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/soundboard.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
