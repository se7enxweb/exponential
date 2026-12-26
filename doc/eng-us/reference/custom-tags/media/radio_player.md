# Radio stream (`radio_player`)

A live internet radio stream with a play and stop button that loads nothing until played.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `radio_player` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | nothing (empty) |
| In the default set | no |
| Editor icon | `rss` |
| JavaScript | yes, `exp-media-audio.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail (own template) |
| schema.org | `RadioStation` (JSON-LD) |
| Search index | `station` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `url` | Stream address | address (URL) | yes |  | https only |
| `station` | Station | text | yes |  | at most 120 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="radio_player" custom:url="https://www.example.org/" custom:station="Example"></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/radio_player.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/radio_player.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
