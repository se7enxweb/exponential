# Album track list (`album_tracklist`)

An album with its cover, artist, year and the list of its tracks.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `album_tracklist` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `list-ul` |
| JavaScript | no |
| Outputs | web |
| Allowed child tags | [`album_track`](album_track.md) |
| schema.org | `MusicAlbum` (JSON-LD) |
| Search index | `title`, `artist` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | yes |  | at most 200 characters |
| `artist` | Artist | text | no |  | at most 200 characters |
| `year` | Year | number | no |  | 1000 - 3000 |
| `image` | Cover image | image (node) | no |  |  |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="album_tracklist" custom:title="Example"><custom name="album_track" custom:title="Example"></custom></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/album_tracklist.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
