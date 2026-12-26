# Software release (`software_release`)

A release of a software with version, date, stability and download, and its notes inside.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `tag` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=software_release` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `product` | Product | text | required; –200 |
| `version` | Version | text | required; –40 |
| `date` | Released | date |  |
| `channel` | Channel | select | default `stable`; `stable` (Stable), `lts` (Long-term support), `beta` (Beta), `alpha` (Alpha) |
| `support_until` | Supported until | date |  |
| `url` | Download | url |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="software_release" custom:product="Example" custom:version="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/software_release.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
