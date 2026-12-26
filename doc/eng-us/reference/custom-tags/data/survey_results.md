# Survey results (`survey_results`)

The answers to one survey question as bars with their share, the number of respondents and the question asked.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `bar-chart-line` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=survey_results` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `question` | Question | text | required; –300 |
| `data` | Answers with shares | textarea | required; –8000 |
| `respondents` | Respondents | number | 0– |
| `unit` | Unit | text | default `%`; –20 |
| `source` | Source address | url | https |
| `format` | Source format | select | default `json`; `json` (JSON), `csv` (CSV), `feed` (RSS or Atom feed) |
| `path` | Path in the source | text | –200 |
| `label_field` | Label column | text | –100 |
| `value_fields` | Value columns | text | –400 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="survey_results" custom:question="Example" custom:data="Yes=58;No=31;Not sure=11"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/survey_results.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
