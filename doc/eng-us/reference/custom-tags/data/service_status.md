# Service status (`service_status`)

Shows whether services are operational, degraded, down or in maintenance, entered by hand or read from an external status source.

Each row is `service=status`, with status `operational`, `degraded`, `outage` or `maintenance`.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `speedometer2` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=service_status` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Services with status | textarea | –8000 |
| `source` | Source address | url | https |
| `path` | Path in the source | text | –200 |
| `name_field` | Name column | text | default `name`; –100 |
| `status_field` | Status column | text | default `status`; –100 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="service_status" custom:data="Website=operational;Mail=degraded;API=maintenance"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/service_status.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
