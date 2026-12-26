# Incident report (`incident_report`)

A report on an incident: what was affected, when it began and ended, impact, cause and the steps taken.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `exclamation-diamond` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=incident_report` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `affected` | Affected | text | –300 |
| `began` | Began | date |  |
| `began_time` | Time began | text | –5 |
| `resolved` | Resolved | date |  |
| `resolved_time` | Time resolved | text | –5 |
| `severity` | Severity | select | default `minor`; `minor` (Minor), `major` (Major), `critical` (Critical) |
| `cause` | Cause | textarea | –1000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="incident_report" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/incident_report.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
