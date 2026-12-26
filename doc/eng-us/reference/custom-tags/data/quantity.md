# Quantity (`quantity`)

An inline value with its unit, such as 42 km or 3.5 kg, machine readable as a schema.org quantitative value.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `123` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=quantity` |
| Inline | yes |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `value` | Value | number | required |
| `unit` | Unit | text | required; –20 |
| `unit_code` | UN/CEFACT unit code | text | –3 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="quantity" custom:value="42.195" custom:unit="km" custom:unit_code="KMT"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/quantity.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
