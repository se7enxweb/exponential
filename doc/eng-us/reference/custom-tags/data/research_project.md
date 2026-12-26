# Research project (`research_project`)

A research project with its lead, partners, period, status and funding, marked up as a schema.org ResearchProject.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `lightning` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=research_project` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Allowed child tags | `grant_info` |
| schema.org | `ResearchProject` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `acronym` | Acronym | text | –40 |
| `lead` | Led by | text | –200 |
| `partners` | Partners | text | –400 |
| `start` | Start | date |  |
| `end` | End | date |  |
| `status` | Status | select | default `running`; `planned` (Planned), `running` (Running), `completed` (Completed) |
| `url` | Project website | url |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="research_project" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/research_project.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
