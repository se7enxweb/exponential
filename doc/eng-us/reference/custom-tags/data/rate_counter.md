# Running counter (`rate_counter`)

An estimate that grows at a known rate per second from a starting value, such as energy used since the year began.

Without the script the tag shows the rate and the start date; the script adds the running estimate and stops counting when the reader prefers reduced motion.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `clock-history` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=rate_counter` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |
| Script | `customtags/rate_counter.js` (enhances only; readable without it) |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `label` | Label | text | required; –200 |
| `start_value` | Value at the start date | number | default `0` |
| `start` | Start date | date | required |
| `rate` | Increase per second | number | required |
| `unit` | Unit | text | –20 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="rate_counter" custom:label="tonnes of CO2 emitted this year" custom:start="2026-01-01" custom:rate="1170"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/rate_counter.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
