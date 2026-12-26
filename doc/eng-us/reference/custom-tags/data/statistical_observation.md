# Statistical figure (`statistical_observation`)

One official statistical figure with what was measured, where, when and by whom, marked up as a schema.org Observation.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `table` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=statistical_observation` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `Observation` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `measured` | What was measured | text | required; –200 |
| `value` | Value | number | required |
| `unit` | Unit | text | –20 |
| `area` | Area | text | –200 |
| `period` | Period | text | –60 |
| `source` | Source | text | –200 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="statistical_observation" custom:measured="Unemployment rate" custom:value="3" custom:unit="%" custom:period="2026-11"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/statistical_observation.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
