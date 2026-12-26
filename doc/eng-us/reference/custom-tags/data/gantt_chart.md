# Gantt chart (`gantt_chart`)

Shows tasks of a plan as bars from their start to their end on one time scale.

Start and end are numbers on one scale: weeks, days or months, named by `unit`.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `list-task` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=gantt_chart` |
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
<paragraph><custom name="gantt_chart" custom:data="Design=1,4;Build=3,9;Test=8,11;Launch=11,12"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/gantt_chart.tpl` and `.../ezxmltags/email/gantt_chart.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
