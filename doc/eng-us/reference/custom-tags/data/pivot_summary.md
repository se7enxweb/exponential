# Cross table (`pivot_summary`)

A cross table of values by two categories with row and column totals, such as sales by region and quarter.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `table` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=pivot_summary` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Data | textarea | required; –8000 |
| `series` | Column names | text | –400 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="pivot_summary" custom:data="North=12,15,11;South=9,10,14" custom:series="Q1, Q2, Q3"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/pivot_summary.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
