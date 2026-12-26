# PDF viewer (`pdf_viewer`)

A PDF file from the media library shown in the page, with a download link that always works.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `pdf_viewer` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | nothing (empty) |
| In the default set | yes |
| Editor icon | `file-earmark-pdf` |
| JavaScript | no |
| Outputs | web, e-mail (own template), print (own template) |
| schema.org | `DigitalDocument` (JSON-LD) |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `file` | File | node | yes |  |  |
| `title` | Title | text | yes |  | at most 200 characters |
| `height` | Height | select | no | `medium` | `small`, `medium`, `large` |
| `page` | Page | number | no |  | 1 - 10000 |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="pdf_viewer" custom:file="123" custom:title="Example"></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/pdf_viewer.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/pdf_viewer.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/print/pdf_viewer.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
