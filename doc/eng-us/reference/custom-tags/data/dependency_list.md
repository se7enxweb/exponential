# Dependencies (`dependency_list`)

A table of the packages a software depends on, with version constraint, license and purpose.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `box-seam` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=dependency_list` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Packages: version, license, purpose | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="dependency_list" custom:data="php=^8.0, PHP-3.01, Runtime;ezcomponents=~2.0, BSD-3, Library"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/dependency_list.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
