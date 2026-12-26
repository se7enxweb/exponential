# Grant (`grant_info`)

States the funding of a project: funder, program, grant number, amount and period, marked up as a schema.org Grant.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `bank` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=grant_info` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `MonetaryGrant` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `funder` | Funder | text | required; –200 |
| `program` | Program | text | –200 |
| `number` | Grant number | text | –60 |
| `amount` | Amount | number | 0– |
| `currency` | Currency | text | default `EUR`; –3 |
| `start` | From | date |  |
| `end` | To | date |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="grant_info" custom:funder="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/grant_info.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
