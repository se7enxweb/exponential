# Podcast episode (`podcast_episode`)

A podcast episode with its player, number, date and show notes.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `podcast_episode` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | yes |
| Editor icon | `file-earmark-music` |
| JavaScript | no |
| Outputs | web, e-mail (own template) |
| schema.org | `PodcastEpisode` (JSON-LD) |
| Search index | `title`, `show` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `file` | Episode file | node | yes |  |  |
| `title` | Title | text | yes |  | at most 200 characters |
| `show` | Show | text | no |  | at most 120 characters |
| `episode` | Episode number | number | no |  | 0 - 100000 |
| `season` | Season | number | no |  | 0 - 1000 |
| `date` | Date | date | no |  |  |
| `duration` | Duration | text | no |  | at most 12 characters; format checked |
| `image` | Cover image | image (node) | no |  |  |
| `transcript` | Transcript | node | no |  |  |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="podcast_episode" custom:file="123" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/podcast_episode.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/podcast_episode.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
