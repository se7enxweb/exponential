# Flight (`flight_info`)

A flight with its number, airline, departure and arrival airports and times, and terminal.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `send` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=flight_info` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `Flight` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `number` | Flight number | text | required; –10 |
| `airline` | Airline | text | –100 |
| `from_airport` | From | text | required; –60 |
| `departs` | Departs | text | –5 |
| `to_airport` | To | text | required; –60 |
| `arrives` | Arrives | text | –5 |
| `date` | Date | date |  |
| `terminal` | Terminal | text | –10 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="flight_info" custom:number="Example" custom:from_airport="FRA" custom:to_airport="JFK"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/flight_info.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
