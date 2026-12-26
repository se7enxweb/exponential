# Duration (`duration`)

An inline length of time such as 1 h 30 min, machine readable as an ISO 8601 duration.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `hourglass-split` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=duration` |
| Inline | yes |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `hours` | Hours | number | default `0`; 0–100000 |
| `minutes` | Minutes | number | default `0`; 0–59 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="duration"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/duration.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
