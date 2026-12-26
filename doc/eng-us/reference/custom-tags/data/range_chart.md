# Range chart (`range_chart`)

Shows the span from a low to a high value for each category, such as daily temperatures.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `arrows-expand-vertical` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=range_chart` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail (own template), print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Data | textarea | required; –8000 |
| `unit` | Unit | text | –20 |
| `source` | Source address | url | https |
| `format` | Source format | select | default `json`; `json` (JSON), `csv` (CSV), `feed` (RSS or Atom feed) |
| `path` | Path in the source | text | –200 |
| `label_field` | Label column | text | –100 |
| `value_fields` | Value columns | text | –400 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="range_chart" custom:data="Jan=-3,4;Apr=4,15;Jul=14,26;Oct=6,14"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/range_chart.tpl` and `.../ezxmltags/email/range_chart.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
