# Occupation profile (`occupation_profile`)

Describes an occupation: tasks, qualifications, typical salary and outlook, marked up as a schema.org Occupation.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `person-badge` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=occupation_profile` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `Occupation` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `code` | Occupation code | text | –40 |
| `qualifications` | Qualifications | text | –300 |
| `skills` | Skills | text | –300 |
| `salary` | Typical salary | text | –100 |
| `outlook` | Outlook | select | default `stable`; `growing` (Growing), `stable` (Stable), `declining` (Declining) |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="occupation_profile" custom:title="Example" custom:code="ISCO 2512"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/occupation_profile.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
