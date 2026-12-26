# Live blog update (`live_blog_update`)

One timed update of a live blog with an optional headline.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `clock` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=live_blog_update` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `date` | Date | date | required |
| `time` | Time | text | required; –5 |
| `headline` | Headline | text | –200 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="live_blog_update" custom:date="2026-12-26" custom:time="14:05"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/live_blog_update.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
