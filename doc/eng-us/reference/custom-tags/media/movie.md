# Film (`movie`)

A film with its poster, director, year, runtime, rating and a trailer link.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `movie` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `film` |
| JavaScript | no |
| Outputs | web |
| schema.org | `Movie` (JSON-LD) |
| Search index | `title`, `director` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | yes |  | at most 200 characters |
| `image` | Poster image | image (node) | no |  |  |
| `director` | Director | text | no |  | at most 200 characters |
| `year` | Year | number | no |  | 1880 - 3000 |
| `runtime` | Runtime (minutes) | number | no |  | 1 - 1000 |
| `rating` | Rating | text | no |  | at most 20 characters |
| `trailer` | Trailer address | address (URL) | no |  | https only |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="movie" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/movie.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
