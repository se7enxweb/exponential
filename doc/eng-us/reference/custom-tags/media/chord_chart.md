# Chord chart (`chord_chart`)

Song text with chords above the words, kept in their place on every screen.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `chord_chart` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | text only |
| In the default set | no |
| Editor icon | `journal-text` |
| JavaScript | no |
| Outputs | web |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | yes |  | at most 200 characters |
| `key` | Key | text | no |  | at most 40 characters |
| `capo` | Capo (fret) | number | no |  | 0 - 12 |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="chord_chart" custom:title="Example">Text</custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/chord_chart.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
