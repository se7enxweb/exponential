# Itinerary (`travel_itinerary`)

The course of a trip day by day, each stop with its place, time and activities.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `signpost-split` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=travel_itinerary` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Allowed child tags | `itinerary_stop` |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `days` | Days | number | 1–365 |
| `distance` | Total distance | number | 0– |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="travel_itinerary"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/travel_itinerary.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
