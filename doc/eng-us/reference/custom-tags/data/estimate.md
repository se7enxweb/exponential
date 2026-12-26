# Estimate (`estimate`)

An inline estimated value with its range or margin, such as 1.2 million (1.0 to 1.4) or 42 ± 3.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `dash` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=estimate` |
| Inline | yes |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `value` | Estimate | number | required |
| `low` | Low | number |  |
| `high` | High | number |  |
| `margin` | Margin (±) | number | 0– |
| `unit` | Unit | text | –20 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="estimate" custom:value="42"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/estimate.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
