# Summary statistics (`summary_statistics`)

Computes the count, sum, mean, median, minimum, maximum and standard deviation of a list of values.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `123` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=summary_statistics` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `values` | Values | textarea | required; –8000 |
| `unit` | Unit | text | –20 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="summary_statistics" custom:values="12,15,17,18,21,22,30"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/summary_statistics.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
