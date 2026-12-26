# Chemical formula (`chemical_formula`)

An inline chemical formula such as H2O or CO2 with the digits set as subscripts and charges as superscripts.

Digits after a letter or bracket become subscripts; `^` starts a charge, such as `SO4^2-`.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `asterisk` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=chemical_formula` |
| Inline | yes |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `formula` | Formula | text | required; –60 |
| `name` | Name | text | –100 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="chemical_formula" custom:formula="H2SO4" custom:name="sulfuric acid"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/chemical_formula.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
