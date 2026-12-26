# SWOT analysis (`swot_analysis`)

Strengths, weaknesses, opportunities and threats in four labelled quadrants, as a list in narrow screens and in print.

Points are separated by `;` in each field.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `layout-sidebar-inset` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=swot_analysis` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `strengths` | Strengths | textarea | –2000 |
| `weaknesses` | Weaknesses | textarea | –2000 |
| `opportunities` | Opportunities | textarea | –2000 |
| `threats` | Threats | textarea | –2000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="swot_analysis" custom:strengths="Loyal customers;Strong brand"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/swot_analysis.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
