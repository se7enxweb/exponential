# Last updated (`last_updated`)

States when a page or another content object was last changed, read from the content itself so it is never out of date.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `calendar3` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=last_updated` |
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
<paragraph><custom name="last_updated" custom:node="2"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/last_updated.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
