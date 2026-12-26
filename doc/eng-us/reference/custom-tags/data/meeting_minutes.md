# Meeting minutes (`meeting_minutes`)

The minutes of a meeting: date, place, chair, attendees and apologies; agenda items, decisions and action items go inside.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `journal-text` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=meeting_minutes` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Allowed child tags | `agenda_item`, `action_item`, `decision_record` |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `date` | Date | date | required |
| `place` | Place | text | –200 |
| `chair` | Chair | text | –100 |
| `minutes_by` | Minutes taken by | text | –100 |
| `attendees` | Attendees | textarea | –2000 |
| `apologies` | Apologies | text | –1000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="meeting_minutes" custom:title="Example" custom:date="2026-12-26"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/meeting_minutes.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
