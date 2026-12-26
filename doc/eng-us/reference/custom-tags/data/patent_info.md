# Patent (`patent_info`)

A patent with its number, title, inventors, holder, filing and grant dates and status.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `lightning` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=patent_info` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `number` | Patent number | text | required; –40 |
| `title` | Title | text | required; –200 |
| `inventors` | Inventors | text | –300 |
| `holder` | Holder | text | –200 |
| `filed` | Filed | date |  |
| `granted` | Granted | date |  |
| `status` | Status | select | default `granted`; `pending` (Pending), `granted` (Granted), `expired` (Expired) |
| `url` | Register entry | url |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="patent_info" custom:number="EP 1 234 567 B1" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/patent_info.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
