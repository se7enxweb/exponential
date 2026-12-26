# Age (`age`)

An inline age in years computed from a date of birth or founding, so it is always current when the page is rendered.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `hourglass-split` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=age` |
| Inline | yes |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `date` | Born or founded on | date | required |
| `label` | Label | text | default ``; –60 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="age" custom:date="1990-06-15"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/age.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
