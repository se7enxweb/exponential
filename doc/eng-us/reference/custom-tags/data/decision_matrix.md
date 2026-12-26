# Decision matrix (`decision_matrix`)

Scores options against weighted criteria and shows the weighted total of each option.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `check2-square` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=decision_matrix` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `criteria` | Criteria with weights | text | required; –1000 |
| `data` | Scores per option | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="decision_matrix" custom:criteria="Price=3,Quality=2,Support=1" custom:data="Option A=4,3,5;Option B=3,5,2"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/decision_matrix.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
