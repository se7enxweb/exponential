# Team member (`team_member`)

One member of a team roster with name, role, department and a contact address.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `person` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=team_member` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `Person` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `name` | Name | text | required; –200 |
| `role` | Role | text | –100 |
| `department` | Department | text | –100 |
| `contact` | Contact address | url | https,mailto |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="team_member" custom:name="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/team_member.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
