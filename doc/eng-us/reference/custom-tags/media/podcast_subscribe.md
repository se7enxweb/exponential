# Podcast subscribe links (`podcast_subscribe`)

Links to follow a podcast in the reader's app: Apple Podcasts, Spotify, another app and the RSS feed.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `podcast_subscribe` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | nothing (empty) |
| In the default set | no |
| Editor icon | `rss` |
| JavaScript | no |
| Outputs | web |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `feed` | Feed address | address (URL) | yes |  | https only |
| `apple` | Apple Podcasts address | address (URL) | no |  | https only |
| `spotify` | Spotify address | address (URL) | no |  | https only |
| `other` | Other app address | address (URL) | no |  | https only |
| `other_label` | Name | text | no |  | at most 60 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="podcast_subscribe" custom:feed="https://www.example.org/"></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/podcast_subscribe.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
