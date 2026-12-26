# Decision record (`decision_record`)

Records a decision: its status, date, the people deciding, the context, the options considered and the consequences inside.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `journal-check` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=decision_record` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `number` | Number | text | –20 |
| `status` | Status | select | default `accepted`; `proposed` (Proposed), `accepted` (Accepted), `rejected` (Rejected), `superseded` (Superseded) |
| `date` | Decided on | date |  |
| `deciders` | Decided by | text | –300 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="decision_record" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/decision_record.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
