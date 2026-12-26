# Video comparison (`video_compare`)

Two video files side by side that play, pause and seek together, for before and after.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `video_compare` |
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
| `before` | Video file | node | yes |  |  |
| `after` | Second video | node | yes |  |  |
| `before_label` | Before label | text | no | `Before` | at most 40 characters |
| `after_label` | After label | text | no | `After` | at most 40 characters |
| `title` | Title | text | yes |  | at most 200 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="video_compare" custom:before="123" custom:after="123" custom:title="Example"></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/video_compare.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/video_compare.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
