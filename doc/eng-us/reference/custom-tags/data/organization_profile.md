# Organization profile (`organization_profile`)

The key facts of an organization: legal name, founding year, headquarters, size, sector and registration, marked up as a schema.org Organization.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `building` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=organization_profile` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `Organization` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `legal_name` | Legal name | text | –200 |
| `founded` | Founded | number | 1000–9999 |
| `headquarters` | Headquarters | text | –200 |
| `employees` | Employees | number | 0– |
| `sector` | Sector | text | –100 |
| `registration` | Registration | text | –100 |
| `url` | Website | url |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="organization_profile" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/organization_profile.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
