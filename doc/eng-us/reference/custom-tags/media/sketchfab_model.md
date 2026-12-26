# Sketchfab 3D model (`sketchfab_model`)

A Sketchfab 3D model that loads only after the reader chose to.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `sketchfab_model` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `box-seam` |
| JavaScript | yes, `exp-consent-facade.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail (own template) |
| Consent | `embed` |
| schema.org | `CreativeWork` (JSON-LD) |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `provider` | Service | select | no | `sketchfab` | `sketchfab` |
| `url` | Model address | address (URL) | yes |  | https only; the service's address |
| `title` | Title | text | yes |  | at most 200 characters |
| `poster` | Preview image (e-mail) | image (node) | no |  |  |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="sketchfab_model" custom:provider="sketchfab" custom:url="https://sketchfab.com/3d-models/example-chair-0123456789abcdef0123456789abcdef" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Privacy

Nothing is loaded from Sketchfab when the page loads. The placeholder names the service; the frame loads only when the reader chooses "Load from Sketchfab". The link to the content always works, also without JavaScript. The frame comes from `sketchfab.com`, which has to be in `[CustomTagSettings] ConsentFrameHosts[]`; without it the tag shows "This content cannot be shown."

Valid addresses are the ones you copy from the service's website; storing any other address is refused.

## Accessibility

The placeholder is a figure with the provider named in text; the load button is a real button, the link a real link. The loaded frame gets the title as its accessible name and takes the focus. The caption (the content of the tag) stays below the frame.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/sketchfab_model.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/sketchfab_model.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
