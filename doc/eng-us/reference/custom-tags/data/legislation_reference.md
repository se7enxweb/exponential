# Legal reference (`legislation_reference`)

An inline reference to a law or regulation and its section, such as § 5 TMG or Art. 6 GDPR, linked to its official text.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `journal-check` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=legislation_reference` |
| Inline | yes |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `act` | Act | text | required; –60 |
| `section` | Section | text | –60 |
| `url` | Official text | url |  |
| `full_name` | Full name | text | –300 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="legislation_reference" custom:act="GDPR" custom:section="Art. 6 (1) f"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/legislation_reference.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
