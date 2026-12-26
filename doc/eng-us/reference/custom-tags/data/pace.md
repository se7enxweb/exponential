# Pace (`pace`)

Computes pace and speed from a distance and a time, such as 5:15 min/km and 11.4 km/h for a 10 km run in 52:30.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `speedometer` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=pace` |
| Inline | yes |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `distance` | Distance in km | number | required; 0.01–100000 |
| `time` | Time | text | required; –8 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="pace" custom:distance="10" custom:time="52:30"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/pace.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
