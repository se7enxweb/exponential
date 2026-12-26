# Guitar tablature (`guitar_tab`)

Guitar or bass tablature in a fixed-width block with its tuning.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `guitar_tab` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | text only |
| In the default set | no |
| Editor icon | `text-paragraph` |
| JavaScript | no |
| Outputs | web |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | yes |  | at most 200 characters |
| `tuning` | Tuning | text | no | `E A D G B E` | at most 60 characters |
| `instrument` | Instrument | select | no | `guitar` | `guitar`, `bass`, `ukulele` |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="guitar_tab" custom:title="Example">Text</custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/guitar_tab.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
