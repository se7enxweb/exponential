# Chemical element (`periodic_element`)

The data of a chemical element: symbol, atomic number, atomic mass, group, period, category and state.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `asterisk` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=periodic_element` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `ChemicalSubstance` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Element | text | required; –200 |
| `symbol` | Symbol | text | required; –3 |
| `number` | Atomic number | number | required; 1–200 |
| `mass` | Atomic mass | number | 0– |
| `group` | Group | number | 1–18 |
| `period` | Period | number | 1–8 |
| `category` | Category | text | –60 |
| `state` | State at 20 °C | select | default `solid`; `solid` (Solid), `liquid` (Liquid), `gas` (Gas) |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="periodic_element" custom:title="Example" custom:symbol="Example" custom:number="3"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/periodic_element.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
