# License notice (`license_info`)

States under which license a work may be reused, who holds the rights, and links the license text.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `shield-check` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=license_info` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `license` | License | select | required; default `cc_by`; `cc_by` (CC BY 4.0), `cc_by_sa` (CC BY-SA 4.0), `cc_by_nd` (CC BY-ND 4.0), `cc_by_nc` (CC BY-NC 4.0), `cc0` (CC0 1.0 (public domain)), `gpl` (GNU GPL v2 or later), `gfdl` (GNU FDL 1.3), `odbl` (Open Database License), `reserved` (All rights reserved) |
| `holder` | Rights holder | text | –200 |
| `year` | Year | number | 1000–9999 |
| `url` | License address | url |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="license_info" custom:license="cc_by"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/license_info.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
