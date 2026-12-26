# Artwork (`artwork`)

A work of art with the artist, title, year, medium and dimensions, like a museum label.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `artwork` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `brush` |
| JavaScript | no |
| Outputs | web |
| schema.org | `VisualArtwork` (JSON-LD) |
| Search index | `title`, `artist`, `medium` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `image` | Image | image (node) | yes |  |  |
| `title` | Title | text | yes |  | at most 200 characters |
| `artist` | Artist | text | yes |  | at most 200 characters |
| `year` | Year | text | no |  | at most 40 characters |
| `medium` | Medium | text | no |  | at most 200 characters |
| `dimensions` | Dimensions | text | no |  | at most 120 characters |
| `credit` | Credit | text | no |  | at most 250 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="artwork" custom:image="123" custom:title="Example" custom:artist="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/artwork.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
