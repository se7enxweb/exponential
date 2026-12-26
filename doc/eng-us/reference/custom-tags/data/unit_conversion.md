# Unit conversion (`unit_conversion`)

An inline value with its conversion into another unit, such as 10 km (6.2 mi) or 20 °C (68 °F), computed on the server.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `arrow-down-up` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=unit_conversion` |
| Inline | yes |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `value` | Value | number | required |
| `conversion` | Conversion | select | required; default `km_mi`; `km_mi` (Kilometers to miles), `mi_km` (Miles to kilometers), `kg_lb` (Kilograms to pounds), `lb_kg` (Pounds to kilograms), `c_f` (Celsius to Fahrenheit), `f_c` (Fahrenheit to Celsius), `m_ft` (Meters to feet), `ft_m` (Feet to meters), `l_gal` (Liters to US gallons), `cm_in` (Centimeters to inches) |
| `decimals` | Decimals | number | default `1`; 0–4 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="unit_conversion" custom:value="10" custom:conversion="km_mi"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/unit_conversion.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
