# Podbean episode (`podbean_episode`)

A podcast episode hosted on Podbean that loads only after the reader chose to.

[All media tags](index.md) · [Custom tag definition reference](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag id | `podbean_episode` |
| Family | media |
| Since | 6.0.15 |
| Placement | block |
| Content | paragraphs, lists, tables and block tags |
| In the default set | no |
| Editor icon | `file-earmark-music` |
| JavaScript | yes, `exp-consent-facade.js`; without JavaScript the content still reads well |
| Outputs | web, e-mail (own template) |
| Consent | `embed` |
| schema.org | `AudioObject` (JSON-LD) |
| Search index | `title` |

## Attributes

| Attribute | Label | Type | Required | Default | Values |
| --- | --- | --- | --- | --- | --- |
| `provider` | Service | select | no | `podbean` | `podbean` |
| `url` | Audio address | address (URL) | yes |  | https only; the service's address |
| `title` | Title | text | yes |  | at most 200 characters |
| `poster` | Preview image (e-mail) | image (node) | no |  |  |

## Example

The stored form (the editor writes it for you):

```xml
<paragraph><custom name="podbean_episode" custom:provider="podbean" custom:url="https://www.podbean.com/player-v2/?i=abcde-123456" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Privacy

Nothing is loaded from Podbean when the page loads. The placeholder names the service; the frame loads only when the reader chooses "Load from Podbean". The link to the content always works, also without JavaScript. The frame comes from `www.podbean.com`, which has to be in `[CustomTagSettings] ConsentFrameHosts[]`; without it the tag shows "This content cannot be shown."

Valid addresses are the ones you copy from the service's website; storing any other address is refused.

## Accessibility

The placeholder is a figure with the provider named in text; the load button is a real button, the link a real link. The loaded frame gets the title as its accessible name and takes the focus. The caption (the content of the tag) stays below the frame.

## Templates

`design/standard/templates/content/datatype/view/ezxmltags/podbean_episode.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/podbean_episode.tpl`. A design overrides any of them with a file of the same name; styles come from `stylesheets/customtags/media.css` and the design tokens (light and dark mode).
