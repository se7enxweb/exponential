# Supply (`howto_supply`)

Something used up by a set of instructions, such as paint or screws, with the amount needed.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `box-seam` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=howto_supply` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| schema.org | `HowToSupply` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `name` | Supply | text | required; –200 |
| `amount` | Amount | text | –60 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="howto_supply" custom:name="Wood glue" custom:amount="50 ml"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/howto_supply.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
