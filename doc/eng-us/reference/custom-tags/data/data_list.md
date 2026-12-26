# Remote data list (`data_list`)

Lists records from an external JSON or CSV source as a list of label and value, read on the server from an allowed host.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `database` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=data_list` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `source` | Source address | url | required; https |
| `format` | Source format | select | default `json`; `json` (JSON), `csv` (CSV) |
| `path` | Path in the source | text | –200 |
| `label_field` | Label column | text | required; –100 |
| `value_field` | Value column | text | –100 |
| `limit` | Number of items | number | default `10`; 1–200 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="data_list" custom:source="https://example.org/feed.xml" custom:label_field="name" custom:value_field="value"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/data_list.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
