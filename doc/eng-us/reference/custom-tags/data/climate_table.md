# Climate table (`climate_table`)

The climate of a place month by month: average high and low temperature, precipitation and sunshine hours.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `sun` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=climate_table` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Months: high, low, precipitation, sunshine | textarea | required; –8000 |
| `place` | Place | text | –100 |
| `period` | Reference period | text | default `1991-2020`; –40 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="climate_table" custom:data="Jan=3, -2, 42, 50;Jul=24, 14, 58, 230"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/climate_table.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
