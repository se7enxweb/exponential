# Statistic (`stat`)

One figure with its label and source, such as a population or a share, typed or read from a data source.

With `source`, the figure is read from the source (for JSON, the value at `path`); `value` is shown when the source cannot be read.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `123` |
| In the default set | yes |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `value` | Figure | text | –40 |
| `label` | Label | text | required; –200 |
| `source_name` | Source | text | –200 |
| `source` | Source address for the figure | url | https |
| `format` | Source format | select | default `json`; `json` (JSON), `csv` (CSV) |
| `path` | Path in the source | text | –200 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="stat" custom:value="3.8 million" custom:label="inhabitants of Berlin"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/stat.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
