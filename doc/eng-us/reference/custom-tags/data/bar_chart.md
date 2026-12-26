# Bar chart (`bar_chart`)

Compares values across categories as bars, one or more series, side by side or stacked.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `bar-chart-line` |
| In the default set | yes |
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
| `orientation` | Orientation | select | default `horizontal`; `horizontal` (Horizontal bars), `vertical` (Vertical columns) |
| `layout` | Layout | select | default `single`; `single` (One series), `grouped` (Grouped series), `stacked` (Stacked series), `percent` (Stacked to 100 %) |
| `style` | Style | select | default `bar`; `bar` (Bars), `lollipop` (Lollipops), `dot` (Dots) |
| `source` | Source address | url | https |
| `format` | Source format | select | default `json`; `json` (JSON), `csv` (CSV), `feed` (RSS or Atom feed) |
| `path` | Path in the source | text | –200 |
| `label_field` | Label column | text | –100 |
| `value_fields` | Value columns | text | –400 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="bar_chart" custom:data="Berlin=3.8;Hamburg=1.9;Munich=1.5"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/bar_chart.tpl` and `.../ezxmltags/email/bar_chart.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
