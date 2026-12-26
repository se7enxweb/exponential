# Sparkline (`sparkline`)

A word-sized line chart inside a sentence that shows the trend of a few values.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `graph-up-arrow` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=sparkline` |
| Inline | yes |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail (own template), print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `values` | Values | text | required; –1000 |
| `label` | Accessible description | text | required; –200 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="sparkline" custom:values="3,5,4,8,6,9" custom:label="Visits rose from 3 to 9 thousand"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/sparkline.tpl` and `.../ezxmltags/email/sparkline.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
