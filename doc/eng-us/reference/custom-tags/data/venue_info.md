# Venue (`venue_info`)

The facts of a venue: address, capacity, rooms, parking, public transport and accessibility, marked up as a schema.org EventVenue.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `building` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=venue_info` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `EventVenue` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `address` | Address | text | –300 |
| `capacity` | Capacity | number | 0– |
| `rooms` | Rooms | number | 0– |
| `parking` | Parking | text | –200 |
| `transit` | Public transport | text | –300 |
| `step_free` | Step-free access | boolean | default `false` |
| `url` | Website | url |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="venue_info" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/venue_info.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
