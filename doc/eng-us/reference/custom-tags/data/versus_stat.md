# Comparison figure (`versus_stat`)

Compares two figures side by side, such as this year against last year or one option against another.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `arrow-down-up` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=versus_stat` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `a_label` | First label | text | required; –100 |
| `a_value` | First figure | text | required; –40 |
| `b_label` | Second label | text | required; –100 |
| `b_value` | Second figure | text | required; –40 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="versus_stat" custom:a_label="2025" custom:a_value="1.2 m" custom:b_label="2026" custom:b_value="1.6 m"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/versus_stat.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
