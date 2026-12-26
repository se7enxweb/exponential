# Building facts (`building_info`)

The facts of a building: architect, years built, height, floors, style and use, and whether it is listed.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `building` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=building_info` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `LandmarksOrHistoricalBuildings` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `architect` | Architect | text | –200 |
| `built` | Built | text | –40 |
| `height` | Height | number | 0– |
| `floors` | Floors | number | 0– |
| `style` | Style | text | –100 |
| `use` | Use | text | –100 |
| `listed` | Listed building | boolean | default `false` |
| `address` | Address | text | –300 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="building_info" custom:title="Example" custom:built="1894-1897"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/building_info.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
