# Comic strip (`comic_strip`)

A comic strip of panels from a folder, read in order with a text version of each panel.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `comic_strip` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `collection` |
| JavaScript | no |
| Outputs | web |
| schema.org | `ComicStory` (JSON-LD) |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `folder` | Image folder | node | yes |  |  |
| `title` | Title | text | yes |  | at most 200 characters |
| `columns` | Panels per row | select | no | `3` | `1`, `2`, `3`, `4` |
| `limit` | Number of items | number | no | `24` | 1 - 100 |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="comic_strip" custom:folder="123" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/comic_strip.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
