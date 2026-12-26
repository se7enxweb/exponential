# Audio comparison (`audio_compare`)

Two recordings, such as before and after, switched at the same moment to hear the difference.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `audio_compare` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | nothing (empty) |
| In the default set | no |
| Editor icon | `file-diff` |
| JavaScript | yes, `exp-media-sync.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail (own template) |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `a` | Sound A | node | yes |  |  |
| `b` | Sound B | node | yes |  |  |
| `label_a` | Label A | text | no | `A` | at most 40 characters |
| `label_b` | Label B | text | no | `B` | at most 40 characters |
| `title` | Title | text | yes |  | at most 200 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="audio_compare" custom:a="123" custom:b="123" custom:title="Example"></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/audio_compare.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/audio_compare.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
