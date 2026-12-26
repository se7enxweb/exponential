# Month calendar (`date_calendar`)

A calendar of one month with marked days, such as opening days, deadlines or school holidays.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `calendar3` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=date_calendar` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `month` | A day in the month | date | required |
| `days` | Marked days | text | –200 |
| `legend` | Meaning of the marks | text | –100 |
| `first_day` | Week starts on | select | default `monday`; `monday` (Monday), `sunday` (Sunday) |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="date_calendar" custom:month="2027-02-01" custom:days="3,14,22" custom:legend="Market days"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/date_calendar.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
