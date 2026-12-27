# Event list (`event_list`)

Lists the events stored below a folder, such as the dates of a calendar, newest first.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `calendar3` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=event_list` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `node` | Calendar folder | node | required |
| `limit` | Number of items | number | default `5`; 1–50 |
| `layout` | Layout | select | default `list`; `list` (List), `compact` (Compact list), `cards` (Cards), `table` (Table) |
| `show_intro` | Show the introduction | boolean | default `false` |
| `classes` | Content classes | text | –300 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="event_list" custom:node="2"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/event_list.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
