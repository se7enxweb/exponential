# Public notice (`public_notice`)

An official notice with its issuing authority, reference, date of publication and the period it is displayed.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `megaphone` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=public_notice` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `authority` | Issued by | text | required; –200 |
| `reference` | Reference | text | –60 |
| `published` | Published on | date | required |
| `until` | Displayed until | date |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="public_notice" custom:title="Example" custom:authority="Example" custom:published="2026-12-26"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/public_notice.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
