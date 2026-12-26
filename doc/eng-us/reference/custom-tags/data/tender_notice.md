# Tender notice (`tender_notice`)

A public procurement notice with the contracting authority, reference, procedure, estimated value, deadline and the place to get the documents.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `briefcase` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=tender_notice` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `authority` | Contracting authority | text | required; –200 |
| `reference` | Reference | text | –60 |
| `procedure` | Procedure | select | default `open`; `open` (Open procedure), `restricted` (Restricted procedure), `negotiated` (Negotiated procedure) |
| `cpv` | CPV code | text | –12 |
| `value` | Estimated value | text | –60 |
| `deadline` | Deadline | date | required |
| `documents` | Tender documents | url |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="tender_notice" custom:title="Example" custom:authority="Example" custom:deadline="2026-12-26"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/tender_notice.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
