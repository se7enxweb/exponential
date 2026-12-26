# Sensitive media (`sensitive_media`)

Images or video hidden behind a content warning until the reader chooses to see them.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `sensitive_media` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `eye-slash` |
| JavaScript | no |
| Outputs | web, e-mail (own template) |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `warning` | Warning | text | yes | `This content may be disturbing.` | at most 200 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="sensitive_media" custom:warning="This content may be disturbing."><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/sensitive_media.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/sensitive_media.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
