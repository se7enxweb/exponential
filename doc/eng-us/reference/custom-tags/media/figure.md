# Figure (`figure`)

An image from the media library with a caption, credit and license.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `figure` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | text and inline tags (the caption) |
| In the default set | yes |
| Editor icon | `image` |
| JavaScript | no |
| Outputs | web |
| schema.org | `ImageObject` (JSON-LD) |
| Search index | `alt`, `credit` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `image` | Image | image (node) | yes |  |  |
| `alt` | Alternative text | text | no |  | at most 250 characters |
| `credit` | Credit | text | no |  | at most 200 characters |
| `license` | License | select | no | `none` | `none`, `cc0`, `cc_by`, `cc_by_sa`, `cc_by_nd`, `cc_by_nc`, `cc_by_nc_sa`, `cc_by_nc_nd`, `public_domain`, `copyright` |
| `link` | Link | address (URL) | no |  |  |
| `size` | Size | select | no | `large` | `small`, `medium`, `large`, `original` |
| `alignment` | Alignment | select | no | `center` | `center`, `left`, `right`, `wide`, `full` |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="figure" custom:image="123">Caption text</custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/figure.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
