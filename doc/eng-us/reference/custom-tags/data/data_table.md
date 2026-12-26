# Data table (`data_table`)

A table of rows and columns from typed data or a source, which readers can sort and filter.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `table` |
| In the default set | yes |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail (own template), print |
| Script | `customtags/data_table.js` (enhances only; readable without it) |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Data | textarea | required; –8000 |
| `series` | Column names | text | –400 |
| `unit` | Unit | text | –20 |
| `sortable` | Readers can sort | boolean | default `true` |
| `filterable` | Readers can filter | boolean | default `false` |
| `source` | Source address | url | https |
| `format` | Source format | select | default `json`; `json` (JSON), `csv` (CSV), `feed` (RSS or Atom feed) |
| `path` | Path in the source | text | –200 |
| `label_field` | Label column | text | –100 |
| `value_fields` | Value columns | text | –400 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="data_table" custom:data="Berlin=3850809,891;Hamburg=1892122,755;Munich=1512491,310" custom:series="Population,Area km2"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/data_table.tpl` and `.../ezxmltags/email/data_table.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
