# Celestial body (`celestial_body`)

The data of a planet, moon, star or other body: type, mass, radius, distance, orbital period and discovery.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `moon` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=celestial_body` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `type` | Type | select | default `planet`; `planet` (Planet), `dwarf` (Dwarf planet), `moon` (Moon), `star` (Star), `asteroid` (Asteroid), `comet` (Comet), `galaxy` (Galaxy) |
| `mass` | Mass | text | –40 |
| `radius` | Mean radius | number | 0– |
| `distance` | Distance | text | –60 |
| `orbit` | Orbital period | text | –40 |
| `discovered` | Discovered | text | –100 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="celestial_body" custom:title="Example" custom:mass="5.97 × 10²⁴ kg"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/celestial_body.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
