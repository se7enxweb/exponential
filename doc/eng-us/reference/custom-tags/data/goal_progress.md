# Goal progress (`goal_progress`)

Shows an amount reached against a goal, such as funds raised or signatures collected, with the share and what remains.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `flag` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=goal_progress` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `label` | Goal | text | required; –200 |
| `reached` | Reached | number | required; 0– |
| `goal` | Goal amount | number | required; 0– |
| `unit` | Unit | text | –20 |
| `deadline` | Deadline | date |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="goal_progress" custom:label="New roof for the club house" custom:reached="18400" custom:goal="25000"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/goal_progress.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
