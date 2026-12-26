# Agenda item (`agenda_item`)

One session of an agenda with its time, title, speaker and room.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `clock` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=agenda_item` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `start` | Start time | text | required; –5 |
| `end` | End time | text | –5 |
| `title` | Title | text | required; –200 |
| `speaker` | Speaker | text | –200 |
| `room` | Room | text | –100 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="agenda_item" custom:start="09:00" custom:end="09:45" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/agenda_item.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
