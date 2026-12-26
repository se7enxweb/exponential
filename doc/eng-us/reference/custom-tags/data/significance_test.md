# Significance test (`significance_test`)

The result of a statistical test: the test used, statistic, degrees of freedom, p-value, effect size and whether it is significant at the level chosen.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `bar-chart-line` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=significance_test` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `test` | Test | text | required; –100 |
| `statistic` | Test statistic | number |  |
| `df` | Degrees of freedom | number | 0– |
| `p_value` | p-value | number | required; 0–1 |
| `alpha` | Significance level | number | default `0.05`; 0–1 |
| `effect` | Effect size | text | –40 |
| `n` | Sample size | number | 0– |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="significance_test" custom:test="Welch&#x27;s t-test" custom:p_value="0.012" custom:effect="d = 0.42"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/significance_test.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
