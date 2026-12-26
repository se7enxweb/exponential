# Cost breakdown (`cost_breakdown`)

How a total amount is made up of its items, with each share and the total, such as the cost of a project.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `piggy-bank` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=cost_breakdown` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Items with amounts | textarea | required; –8000 |
| `unit` | Currency or unit | text | default `EUR`; –20 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="cost_breakdown" custom:data="Staff=52000;Rent=18000;Equipment=9000;Travel=4000"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/cost_breakdown.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
