# Deadline notice (`deadline_notice`)

States a deadline and whether it is open, closing soon or closed, such as for applications or comments.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `exclamation-diamond` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=deadline_notice` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |
| Script | `customtags/countdown.js` (enhances only; readable without it) |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `date` | Deadline | date | required |
| `time` | Time | text | default `23:59`; –5 |
| `soon_days` | Days counted as soon | number | default `7`; 0–90 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="deadline_notice" custom:date="2027-01-31"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/deadline_notice.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
