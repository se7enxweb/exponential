# Video grid (`video_grid`)

A grid of the videos in a folder, each shown with its poster and opened in a dialog.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `video_grid` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | nothing (empty) |
| In the default set | no |
| Editor icon | `collection-play` |
| JavaScript | yes, `exp-media-lightbox.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail (own template) |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `folder` | Folder | node | yes |  |  |
| `columns` | Columns | select | no | `3` | `2`, `3`, `4` |
| `limit` | Number of items | number | no | `12` | 1 - 100 |
| `title` | Title | text | no |  | at most 200 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="video_grid" custom:folder="123" custom:title="Example"></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/video_grid.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/video_grid.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
