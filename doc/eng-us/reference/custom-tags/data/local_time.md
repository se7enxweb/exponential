# Local time (`local_time`)

An inline date and time given in UTC and shown in the time zone of each reader.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `globe` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=local_time` |
| Inline | yes |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |
| Script | `customtags/local_time.js` (enhances only; readable without it) |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `date` | Date (UTC) | date | required |
| `time` | Time (UTC) | text | required; –5 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="local_time" custom:date="2027-01-15" custom:time="16:00"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/local_time.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
