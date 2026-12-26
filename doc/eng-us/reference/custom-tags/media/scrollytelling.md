# Scrollytelling (`scrollytelling`)

A story where an image stays in view and changes as the reader scrolls through the text steps.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `scrollytelling` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `layout-sidebar-inset` |
| JavaScript | yes, `exp-media-scrolly.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail and print: the static fallback |
| Allowed child tags | [`scrollytelling_step`](scrollytelling_step.md) |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `title` | Title | text | no |  | at most 200 characters |
| `side` | Sticky side | select | no | `left` | `left`, `right` |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="scrollytelling" custom:title="Example"><custom name="scrollytelling_step" custom:image="123"><paragraph>Text.</paragraph></custom></custom></paragraph>
```

## Accessibility

Native elements (figure, video, audio, details, lists); images have a text alternative (the image's own alternative text when the tag gives none); buttons added by script have labels and visible focus; motion stops with prefers-reduced-motion. Colors come from the design tokens and keep their contrast in light and dark mode.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/scrollytelling.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
