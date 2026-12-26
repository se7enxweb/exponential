# Pronunciation (`pronunciation`)

A word with its phonetic spelling and a recording of how it is said.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `pronunciation` |
| Family | media |
| Since | 6.0.15 |
| Placement | inside a line of text (inline) |
| Content | text only |
| In the default set | no |
| Editor icon | `translate` |
| JavaScript | yes, `exp-media-audio.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail and print: the static fallback |
| Search index | `ipa` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `ipa` | Phonetic spelling | text | yes |  | at most 120 characters |
| `file` | Audio file | node | no |  |  |
| `language` | Language | text | no |  | at most 35 characters; format checked |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph>A <custom name="pronunciation" custom:ipa="Example">Text</custom> inside a paragraph.</paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/pronunciation.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
