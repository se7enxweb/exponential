# Available translations (`available_translations`)

Lists the languages a page is available in, each linked to that translation.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `translate` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=available_translations` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `node` | Content | node | required |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="available_translations" custom:node="2"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/available_translations.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
