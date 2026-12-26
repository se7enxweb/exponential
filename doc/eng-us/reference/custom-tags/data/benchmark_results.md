# Benchmark results (`benchmark_results`)

Compares measured results of systems or versions as bars, stating whether higher or lower is better.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `speedometer2` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=benchmark_results` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail (own template), print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Data | textarea | required; –8000 |
| `unit` | Unit | text | –20 |
| `better` | Better is | select | default `higher`; `higher` (Higher), `lower` (Lower) |
| `method` | Method | text | –300 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="benchmark_results" custom:data="Version A=1240;Version B=1810;Version C=2075" custom:method="1000 requests, 8 workers"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/benchmark_results.tpl` and `.../ezxmltags/email/benchmark_results.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
