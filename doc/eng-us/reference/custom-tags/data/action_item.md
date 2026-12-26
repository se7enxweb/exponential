# Action item (`action_item`)

A task agreed in a meeting or plan with the person responsible, the due date and its status.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `check2-square` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=action_item` |
| Inline | no (block) |
| Contains | text and inline tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `owner` | Responsible | text | –100 |
| `due` | Due | date |  |
| `status` | Status | select | default `open`; `open` (Open), `in_progress` (In progress), `done` (Done) |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="action_item">Text</custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/action_item.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
