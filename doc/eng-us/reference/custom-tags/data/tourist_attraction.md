# Attraction (`tourist_attraction`)

A place to visit with address, opening hours, admission, accessibility and website, marked up as a schema.org TouristAttraction.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `geo-alt` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=tourist_attraction` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `TouristAttraction` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `address` | Address | text | –300 |
| `hours` | Opening hours | text | –200 |
| `admission` | Admission | text | –100 |
| `accessible` | Wheelchair accessible | boolean | default `false` |
| `url` | Website | url |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="tourist_attraction" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/tourist_attraction.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
