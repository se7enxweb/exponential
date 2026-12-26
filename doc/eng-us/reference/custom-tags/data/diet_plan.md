# Diet plan (`diet_plan`)

A diet plan with its purpose, daily energy and duration; the meals or rules are listed inside.

The tag states facts; it is no substitute for advice from a professional.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `list-task` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=diet_plan` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Allowed child tags | `nutrition_facts`, `howto_step` |
| schema.org | `Diet` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `purpose` | Purpose | text | –200 |
| `calories` | Energy per day | number | 0–10000 |
| `weeks` | Duration in weeks | number | 1–104 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="diet_plan" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/diet_plan.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
