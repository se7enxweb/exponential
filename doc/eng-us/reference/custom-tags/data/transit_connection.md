# Transit connection (`transit_connection`)

A public transport connection with its legs: lines, departure and arrival times and changes.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `arrow-right` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=transit_connection` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Legs: departs, arrives, line, to | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="transit_connection" custom:data="Main Station=08:12, 08:31, S1, Airport;Airport=08:45, 09:20, Bus 77, Trade Fair"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/transit_connection.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
