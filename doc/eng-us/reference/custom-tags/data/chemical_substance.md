# Chemical substance (`chemical_substance`)

The key data of a substance: formula, CAS number, molar mass, melting and boiling point, density and hazards.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `asterisk` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=chemical_substance` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `ChemicalSubstance` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `formula` | Formula | text | –60 |
| `cas` | CAS number | text | –12 |
| `molar_mass` | Molar mass | number | 0– |
| `melting` | Melting point | number |  |
| `boiling` | Boiling point | number |  |
| `density` | Density | number | 0– |
| `hazards` | Hazards | text | –300 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="chemical_substance" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/chemical_substance.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
