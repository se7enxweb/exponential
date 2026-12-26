# Voice message (`voice_message`)

A recorded voice message with its speaker, date, player and a transcript to open.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `voice_message` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `chat-left-dots` |
| JavaScript | no |
| Outputs | web, e-mail (own template) |
| schema.org | `AudioObject` (JSON-LD) |
| Search index | `speaker` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `file` | Audio file | node | yes |  |  |
| `speaker` | Speaker | text | yes |  | at most 120 characters |
| `date` | Date | date | no |  |  |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="voice_message" custom:file="123" custom:speaker="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/voice_message.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/voice_message.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
