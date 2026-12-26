# Growth rate (`growth_rate`)

Computes the change between two values: absolute, in percent and, over several years, the compound annual growth rate.

The annual rate is found by bisection on the server, to 0.01 percent.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `graph-up-arrow` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=growth_rate` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `start` | Start value | number | required |
| `end` | End value | number | required |
| `years` | Years between | number | 0–200 |
| `unit` | Unit | text | –20 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="growth_rate" custom:start="120" custom:end="180" custom:years="5"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/growth_rate.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
