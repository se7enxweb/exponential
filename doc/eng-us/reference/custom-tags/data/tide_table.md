# Tide table (`tide_table`)

High and low water times and heights at a place for one or more days.

Each tide is `time HW|LW height`, HW for high and LW for low water.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `arrow-down-up` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=tide_table` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Days with tides | textarea | required; –8000 |
| `place` | Place | text | –100 |
| `unit` | Height unit | text | default `m`; –10 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="tide_table" custom:data="2027-03-01=04:12 HW 3.4, 10:31 LW 0.6, 16:40 HW 3.5, 22:58 LW 0.5"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/tide_table.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
