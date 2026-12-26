# Funnel chart (`funnel_chart`)

Shows how many remain at each stage of a process, such as visitors who become customers.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `arrow-down` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=funnel_chart` |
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
<paragraph><custom name="funnel_chart" custom:data="Visits=10000;Sign-ups=2400;Trials=900;Customers=310"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/funnel_chart.tpl` and `.../ezxmltags/email/funnel_chart.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
