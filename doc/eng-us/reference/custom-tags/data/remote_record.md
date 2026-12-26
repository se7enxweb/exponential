# Remote record (`remote_record`)

Shows the fields of one record from an external JSON source, such as the figures of a public registry entry.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `file-earmark-code` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=remote_record` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `source` | Source address | url | required; https |
| `path` | Path in the source | text | –200 |
| `fields` | Fields to show | text | required; –400 |
| `labels` | Labels of the fields | text | –400 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="remote_record" custom:source="https://example.org/feed.xml" custom:fields="name, population, area" custom:labels="Name, Population, Area"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/remote_record.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
