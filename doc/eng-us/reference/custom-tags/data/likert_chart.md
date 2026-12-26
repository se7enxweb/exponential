# Survey scale chart (`likert_chart`)

Shows answers on an agreement scale as bars that spread left for disagreement and right for agreement.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `sliders` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=likert_chart` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail (own template), print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Data | textarea | required; –8000 |
| `series` | Series names | text | –400 |
| `unit` | Unit | text | –20 |
| `source` | Source address | url | https |
| `format` | Source format | select | default `json`; `json` (JSON), `csv` (CSV), `feed` (RSS or Atom feed) |
| `path` | Path in the source | text | –200 |
| `label_field` | Label column | text | –100 |
| `value_fields` | Value columns | text | –400 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="likert_chart" custom:data="Easy to use=5,10,30,55;Fast=8,17,40,35"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/likert_chart.tpl` and `.../ezxmltags/email/likert_chart.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
