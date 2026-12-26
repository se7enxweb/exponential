# Itinerary stop (`itinerary_stop`)

One stop or day of an itinerary with day, place, overnight stay and distance.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `geo-alt` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=itinerary_stop` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `day` | Day | number | 1–365 |
| `title` | Place | text | required; –200 |
| `overnight` | Overnight stay | text | –200 |
| `distance` | Distance | number | 0– |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="itinerary_stop" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/itinerary_stop.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
