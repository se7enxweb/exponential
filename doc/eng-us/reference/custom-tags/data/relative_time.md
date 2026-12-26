# Relative time (`relative_time`)

An inline point in time that reads as "3 days ago" or "in 2 hours" for the reader, with the exact time kept.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `clock` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=relative_time` |
| Inline | yes |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |
| Script | `customtags/relative_time.js` (enhances only; readable without it) |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `date` | Date | date | required |
| `time` | Time | text | default `00:00`; –5 |
| `timezone` | UTC offset | text | default `+00:00`; –6 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="relative_time" custom:date="2026-12-24"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/relative_time.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
