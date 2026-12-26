# Software application (`software_application`)

An application with its category, operating systems, version, license and price, marked up as a schema.org SoftwareApplication.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `laptop` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=software_application` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Allowed child tags | `system_requirements` |
| schema.org | `SoftwareApplication` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `category` | Category | select | default `BusinessApplication`; `BusinessApplication` (Business), `DeveloperApplication` (Development), `EducationalApplication` (Education), `GameApplication` (Game), `MultimediaApplication` (Multimedia), `UtilitiesApplication` (Utility) |
| `os` | Operating systems | text | –200 |
| `version` | Version | text | –40 |
| `license` | License | text | –100 |
| `price` | Price | text | –40 |
| `url` | Download or website | url |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="software_application" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/software_application.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
