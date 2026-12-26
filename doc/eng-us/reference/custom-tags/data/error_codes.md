# Error codes (`error_codes`)

A reference table of error codes with their meaning and what to do, such as for an API or a device.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `exclamation-triangle` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=error_codes` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Codes: meaning, remedy | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="error_codes" custom:data="404=Not found, Check the address;429=Too many requests, Wait and retry"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/error_codes.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
