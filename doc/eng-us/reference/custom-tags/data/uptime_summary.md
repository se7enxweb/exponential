# Uptime summary (`uptime_summary`)

The availability of services over a period in percent with the downtime it allows, compared with a target.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `speedometer2` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=uptime_summary` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Services with uptime in percent | textarea | required; –8000 |
| `target` | Target | number | default `99.9`; 0–100 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="uptime_summary" custom:data="Website=99.98;API=99.91;Mail=100"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/uptime_summary.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
