# Energy label (`energy_label`)

The EU energy efficiency class of a product from A to G with its yearly consumption, the class named in text beside the colored scale.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `lightning` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=energy_label` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `class` | Efficiency class | select | required; default `C`; `A` (A), `B` (B), `C` (C), `D` (D), `E` (E), `F` (F), `G` (G) |
| `consumption` | Consumption per year | number | 0– |
| `unit` | Unit | text | default `kWh`; –20 |
| `product` | Product | text | –200 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="energy_label" custom:class="C"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/energy_label.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
