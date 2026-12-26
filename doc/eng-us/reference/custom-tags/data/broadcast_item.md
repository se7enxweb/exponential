# Broadcast (`broadcast_item`)

One show in a broadcast schedule with its start time, title, episode and whether it is live.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `play-fill` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=broadcast_item` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `start` | Start time | text | required; –5 |
| `title` | Title | text | required; –200 |
| `episode` | Episode | text | –100 |
| `live` | Live | boolean | default `false` |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="broadcast_item" custom:start="20:15" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/broadcast_item.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
