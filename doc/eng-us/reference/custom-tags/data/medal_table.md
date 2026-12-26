# Medal table (`medal_table`)

Gold, silver and bronze medals per country or team with the total, in the order given.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `star` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=medal_table` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Countries: gold, silver, bronze | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="medal_table" custom:data="Norway=16,8,13;Germany=12,10,5"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/medal_table.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
