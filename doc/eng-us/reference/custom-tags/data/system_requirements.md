# System requirements (`system_requirements`)

The minimum and recommended requirements of a software: system, processor, memory, disk and more.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `cpu` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=system_requirements` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Requirements: minimum, recommended | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="system_requirements" custom:data="Operating system=Linux, Windows 11, macOS 14;Memory=4 GB, 8 GB;Disk=2 GB, 10 GB"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/system_requirements.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
