# Film screening (`film_screening`)

A film screening with its poster, date, start time, venue, language version and a ticket link.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `film_screening` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `film` |
| JavaScript | no |
| Outputs | web |
| schema.org | `ScreeningEvent` (JSON-LD) |
| Search index | `title`, `venue` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | yes |  | at most 200 characters |
| `image` | Poster image | image (node) | no |  |  |
| `date` | Date | date | yes |  |  |
| `time` | Start time | text | no |  | at most 20 characters |
| `venue` | Venue | text | yes |  | at most 200 characters |
| `version` | Language version | text | no |  | at most 80 characters |
| `url` | Ticket address | address (URL) | no |  | https only |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="film_screening" custom:title="Example" custom:date="2026-12-26" custom:venue="Example" custom:url="https://www.example.org/"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/film_screening.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
