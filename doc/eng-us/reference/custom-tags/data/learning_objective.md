# Learning objective (`learning_objective`)

One thing a learner can do after a unit, stated with an action verb and, if wanted, its level in Bloom's taxonomy.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `check-circle-fill` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=learning_objective` |
| Inline | no (block) |
| Contains | text and inline tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `level` | Level of thinking | select | default ``; `` (Not stated), `remember` (Remember), `understand` (Understand), `apply` (Apply), `analyze` (Analyze), `evaluate` (Evaluate), `create` (Create) |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="learning_objective">Text</custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/learning_objective.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
