# Vinyl record (`vinyl_record`)

A vinyl record with its cover, artist, record label, catalog number, size, speed and year.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `vinyl_record` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `collection-play` |
| JavaScript | no |
| Outputs | web |
| schema.org | `MusicRelease` (JSON-LD) |
| Search index | `title`, `artist`, `publisher`, `catalog` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | yes |  | at most 200 characters |
| `artist` | Artist | text | yes |  | at most 200 characters |
| `publisher` | Record label | text | no |  | at most 200 characters |
| `catalog` | Catalog number | text | no |  | at most 60 characters |
| `size` | Size (inches) | select | no | `12` | `7`, `10`, `12` |
| `speed` | Speed (rpm) | select | no | `33` | `33`, `45`, `78` |
| `year` | Year | number | no |  | 1880 - 3000 |
| `image` | Cover image | image (node) | no |  |  |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="vinyl_record" custom:title="Example" custom:artist="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/vinyl_record.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
