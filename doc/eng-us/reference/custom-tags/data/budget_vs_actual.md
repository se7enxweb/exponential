# Budget and actual (`budget_vs_actual`)

Planned against actual amounts per item with the difference, over-runs marked in text.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `piggy-bank` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=budget_vs_actual` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Items: budget, actual | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="budget_vs_actual" custom:data="Staff=50000,52000;Rent=18000,18000;Travel=6000,4000"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/budget_vs_actual.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
