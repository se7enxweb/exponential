# Instruction tip (`howto_tip`)

A tip that belongs to a set of instructions, such as a shortcut or a warning about a common mistake.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `info-circle` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=howto_tip` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `HowToTip` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |


## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="howto_tip"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/howto_tip.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
