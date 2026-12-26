# Broadcast schedule (`broadcast_schedule`)

The program of a TV or radio channel or a live stream for a day, with its shows in order of time.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `collection-play` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=broadcast_schedule` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Allowed child tags | `broadcast_item` |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `channel` | Channel | text | –100 |
| `date` | Date | date |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="broadcast_schedule"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/broadcast_schedule.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
