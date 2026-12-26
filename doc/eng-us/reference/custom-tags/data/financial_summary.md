# Financial summary (`financial_summary`)

The key financial figures of a period: revenue, operating result, net income, cash flow and the change from the year before.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `piggy-bank` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=financial_summary` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `period` | Period | text | –60 |
| `currency` | Currency | text | default `EUR`; –3 |
| `revenue` | Revenue | number |  |
| `operating_result` | Operating result | number |  |
| `net_income` | Net income | number |  |
| `cash_flow` | Cash flow | number |  |
| `employees` | Employees | number | 0– |
| `change` | Revenue change from the year before | number |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="financial_summary" custom:period="FY 2026"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/financial_summary.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
