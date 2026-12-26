# Vehicle specifications (`vehicle_specs`)

The specifications of a vehicle: make, model, year, drive, power, consumption, range and seats, marked up as a schema.org Vehicle.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `speedometer` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=vehicle_specs` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `Vehicle` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Model | text | required; –200 |
| `make` | Make | text | –100 |
| `year` | Year | number | 1000–9999 |
| `fuel` | Drive | select | default `electric`; `electric` (Electric), `hybrid` (Hybrid), `petrol` (Petrol), `diesel` (Diesel), `hydrogen` (Hydrogen) |
| `power` | Power | number | 0– |
| `consumption` | Consumption | text | –40 |
| `range` | Range | number | 0– |
| `seats` | Seats | number | 1–100 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="vehicle_specs" custom:title="Example" custom:consumption="16.5 kWh/100 km"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/vehicle_specs.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
