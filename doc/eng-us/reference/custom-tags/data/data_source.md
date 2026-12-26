# Data source (`data_source`)

Names the source of the data shown nearby, with its publisher, address and the date it was retrieved.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `database` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=data_source` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `name` | Source | text | required; –200 |
| `dataset` | Table or dataset | text | –200 |
| `url` | Address | url |  |
| `retrieved` | Retrieved on | date |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="data_source" custom:name="Federal Statistical Office" custom:dataset="Table 12411-0001"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/data_source.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
