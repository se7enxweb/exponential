# Reference range (`reference_range`)

A table of laboratory or measured values with their normal ranges, such as blood values, with values outside marked.

The tag states facts; it is no substitute for advice from a professional.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `table` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=reference_range` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Values: measured, low, high, unit | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="reference_range" custom:data="Hemoglobin=14.2, 12, 16, g/dl;Glucose=112, 70, 99, mg/dl"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/reference_range.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
