# RACI matrix (`raci_matrix`)

Who is responsible, accountable, consulted and informed for each task, with the letters explained for screen readers.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `people` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=raci_matrix` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Tasks with one letter per role | textarea | required; –8000 |
| `series` | Roles | text | required; –400 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="raci_matrix" custom:data="Budget=A,R,C,I;Launch=I,A,R,C" custom:series="Board, Lead, Team, Staff"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/raci_matrix.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
