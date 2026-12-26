# Credential (`credential_info`)

A degree, certificate or badge someone holds, with its issuer, date and an address to verify it.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `shield-check` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=credential_info` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `EducationalOccupationalCredential` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `category` | Kind | select | default `certificate`; `degree` (Degree), `certificate` (Certificate), `license` (License), `badge` (Badge) |
| `issuer` | Issued by | text | –200 |
| `issued` | Issued on | date |  |
| `expires` | Valid until | date |  |
| `verify` | Verification address | url |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="credential_info" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/credential_info.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
