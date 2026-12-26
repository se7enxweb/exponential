# Office document preview (`document_preview`)

A public Word, Excel or PowerPoint file shown in the Microsoft viewer after the reader chose to.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `document_preview` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `file-earmark-text` |
| JavaScript | yes, `exp-consent-facade.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail (own template) |
| Consent | `embed` |
| schema.org | `DigitalDocument` (JSON-LD) |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `provider` | Service | select | no | `office` | `office` |
| `url` | Document address | address (URL) | yes |  | https only; the service's address |
| `title` | Title | text | yes |  | at most 200 characters |
| `poster` | Preview image (e-mail) | image (node) | no |  |  |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="document_preview" custom:provider="office" custom:url="https://www.example.org/files/report.pptx" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Privacy

Nothing is loaded from Microsoft Office when the page loads. The placeholder names the service; the frame loads only when the reader chooses "Load from Microsoft Office". The link to the content always works, also without JavaScript. The frame comes from `view.officeapps.live.com`, which has to be in `[CustomTagSettings] ConsentFrameHosts[]`; without it the tag shows "This content cannot be shown."

Valid addresses are the ones you copy from the service's website; storing any other address is refused.

## Accessibility

The placeholder is a figure with the provider named in text; the load button is a real button, the link a real link. The loaded frame gets the title as its accessible name and takes the focus. The caption (the content of the tag) stays below the frame.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/document_preview.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/document_preview.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
