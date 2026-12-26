# Instruction step (`howto_step`)

One step of a set of instructions, with an optional short name; numbered in the order of the steps.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `arrow-right` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=howto_step` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `HowToStep` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `name` | Short name | text | –200 |
| `number` | Step number | number | 1–999 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="howto_step"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/howto_step.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
