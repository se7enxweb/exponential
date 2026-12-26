# Tool (`howto_tool`)

A tool needed for a set of instructions and not used up, such as a drill or a ladder.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `tools` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=howto_tool` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| schema.org | `HowToTool` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `name` | Tool | text | required; –200 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="howto_tool" custom:name="Cordless drill"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/howto_tool.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
