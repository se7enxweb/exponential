# Distance table (`distance_table`)

A table of distances between places, each place a row and a column, such as road distances between cities.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `table` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=distance_table` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Places with distances to each place | textarea | required; –8000 |
| `unit` | Unit | text | default `km`; –10 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="distance_table" custom:data="Berlin=0,289,585;Hamburg=289,0,612;Munich=585,612,0"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/distance_table.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
