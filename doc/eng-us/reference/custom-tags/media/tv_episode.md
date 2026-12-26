# TV episode (`tv_episode`)

An episode of a TV series with its season, number, air date and summary.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `tv_episode` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `display` |
| JavaScript | no |
| Outputs | web |
| schema.org | `TVEpisode` (JSON-LD) |
| Search index | `title`, `series` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | yes |  | at most 200 characters |
| `series` | Series | text | yes |  | at most 200 characters |
| `season` | Season | number | no |  | 0 - 1000 |
| `episode` | Episode number | number | no |  | 0 - 10000 |
| `date` | Date | date | no |  |  |
| `image` | Image | image (node) | no |  |  |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="tv_episode" custom:title="Example" custom:series="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/tv_episode.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
