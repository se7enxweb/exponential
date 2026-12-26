# Ratio (`ratio`)

An inline share such as 3 of 4, computed into a percentage in the sentence.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `circle-half` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=ratio` |
| Inline | yes |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `part` | Part | number | required; 0– |
| `total` | Total | number | required; 0– |
| `show` | Show | select | default `both`; `both` (Part and percentage), `percent` (Percentage only), `part` (Part only) |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="ratio" custom:part="3" custom:total="4"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/ratio.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
