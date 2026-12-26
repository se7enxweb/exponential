# Event (`event`)

An event with its dates, place, organizer and status, marked up as a schema.org Event.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `calendar3` |
| In the default set | yes |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `Event` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `start` | Start date | date | required |
| `start_time` | Start time | text | –5 |
| `end` | End date | date |  |
| `location` | Place | text | –200 |
| `organizer` | Organizer | text | –200 |
| `mode` | Attendance | select | default `offline`; `offline` (In person), `online` (Online), `mixed` (In person and online) |
| `status` | Status | select | default `scheduled`; `scheduled` (Scheduled), `postponed` (Postponed), `cancelled` (Cancelled), `moved_online` (Moved online) |
| `url` | More information | url |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="event" custom:title="Example" custom:start="2027-03-12" custom:start_time="19:30"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/event.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
