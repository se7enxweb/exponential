# Risk register (`risk_matrix`)

A register of risks with likelihood and impact from 1 to 5, their score and the response planned; high scores are marked in text.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `exclamation-triangle` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=risk_matrix` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Risks: likelihood, impact, response | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="risk_matrix" custom:data="Supplier fails=2,5,Second supplier;Key person leaves=3,3,Documentation"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/risk_matrix.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
