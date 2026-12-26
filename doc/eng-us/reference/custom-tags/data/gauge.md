# Gauge (`gauge`)

Shows one value on a scale from a minimum to a maximum, as a half-circle dial with the value in words.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `speedometer` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=gauge` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `label` | Label | text | required; –200 |
| `value` | Value | number | required |
| `min` | Minimum | number | default `0` |
| `max` | Maximum | number | default `100` |
| `unit` | Unit | text | –20 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="gauge" custom:label="Air quality index" custom:value="42"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/gauge.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
