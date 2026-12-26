# Performance indicator (`kpi_card`)

A key performance indicator with its current value, target and change from the previous period.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `speedometer2` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=kpi_card` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `label` | Indicator | text | required; –120 |
| `value` | Value | number | required |
| `previous` | Previous value | number |  |
| `target` | Target | number |  |
| `unit` | Unit | text | –20 |
| `period` | Period | text | –60 |
| `better` | Better is | select | default `higher`; `higher` (Higher), `lower` (Lower) |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="kpi_card" custom:label="Monthly active users" custom:value="48200" custom:previous="45100" custom:target="50000" custom:period="December 2026"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/kpi_card.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
