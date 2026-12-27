# Member list (`member_list`)

Lists the members of a user group, such as the editorial team or a club board, by name.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `people` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=member_list` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `node` | User group | node | required |
| `limit` | Number of items | number | default `20`; 1–200 |
| `layout` | Layout | select | default `list`; `list` (List), `compact` (Compact list), `cards` (Cards), `table` (Table) |
| `classes` | Content classes | text | –300 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="member_list" custom:node="2"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/member_list.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
