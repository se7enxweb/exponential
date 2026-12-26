# Conversion table (`conversion_table`)

Lists values in one unit next to their equivalents in another unit, computed with a factor.

Each value is multiplied by `factor`, then `offset` is added (for temperatures: factor 1.8, offset 32 from °C to °F).

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `arrow-repeat` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=conversion_table` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `from_unit` | From unit | text | required; –30 |
| `to_unit` | To unit | text | required; –30 |
| `factor` | Factor | number | required |
| `offset` | Offset | number | default `0` |
| `values` | Values | text | required; –1000 |
| `decimals` | Decimal places | number | default `2`; 0–6 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="conversion_table" custom:from_unit="km" custom:to_unit="mi" custom:factor="0.621371" custom:values="1,5,10,21.1,42.2"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/conversion_table.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
