# Photo details (`photo_metadata`)

The camera, lens and exposure settings of a photo, as photographers note them.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `photo_metadata` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | nothing (empty) |
| In the default set | no |
| Editor icon | `info-circle` |
| JavaScript | no |
| Outputs | web |
| Search index | `camera`, `lens` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `camera` | Camera | text | no |  | at most 80 characters |
| `lens` | Lens | text | no |  | at most 80 characters |
| `aperture` | Aperture | text | no |  | at most 12 characters |
| `exposure` | Exposure | text | no |  | at most 16 characters |
| `iso` | ISO | number | no |  | 25 - 409600 |
| `focal` | Focal length | text | no |  | at most 12 characters |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="photo_metadata"></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/photo_metadata.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
