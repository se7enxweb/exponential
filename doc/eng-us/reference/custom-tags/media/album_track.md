# Album track (`album_track`)

One track of an album track list with its number, artist, duration and an optional player.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `album_track` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | nothing (empty) |
| In the default set | no |
| Editor icon | `file-earmark-music` |
| JavaScript | no |
| Outputs | web |
| schema.org | `MusicRecording` (JSON-LD) |
| Search index | `title`, `artist` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | yes |  | at most 200 characters |
| `number` | Track number | number | no |  | 1 - 999 |
| `artist` | Artist | text | no |  | at most 200 characters |
| `duration` | Duration | text | no |  | at most 12 characters; format checked |
| `file` | Audio file | node | no |  |  |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="album_track" custom:title="Example"></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/album_track.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
