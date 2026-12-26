# Social post card (`social_post_card`)

A post from a social network shown as a static card with a link, with no third-party requests.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `social_post_card` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `chat-left-text` |
| JavaScript | no |
| Outputs | web |
| schema.org | `SocialMediaPosting` (JSON-LD) |
| Search index | `author` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `url` | Post address | address (URL) | yes |  | https only |
| `author` | Author | text | yes |  | at most 120 characters |
| `platform` | Platform | text | no |  | at most 60 characters |
| `date` | Date | date | no |  |  |
| `image` | Image | image (node) | no |  |  |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="social_post_card" custom:url="https://www.example.org/" custom:author="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/social_post_card.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
