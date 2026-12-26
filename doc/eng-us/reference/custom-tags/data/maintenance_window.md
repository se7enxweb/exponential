# Maintenance window (`maintenance_window`)

Announces planned maintenance: the services affected, start and end and the expected impact.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `wrench-adjustable` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=maintenance_window` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `services` | Services affected | text | –300 |
| `date` | Date | date | required |
| `start` | From | text | required; –5 |
| `end` | To | text | –5 |
| `timezone` | Time zone | text | default `UTC`; –40 |
| `impact` | Impact | select | default `partial`; `none` (No interruption expected), `partial` (Partial interruption), `full` (Full interruption) |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="maintenance_window" custom:date="2026-12-26" custom:start="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/maintenance_window.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
