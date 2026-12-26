# Grading scale (`grade_scale`)

A grading scale with the grades, their names and the points or percentages needed for each.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `list-ul` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=grade_scale` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Grades: name, range | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="grade_scale" custom:data="1=Very good, 92-100;2=Good, 81-91;3=Satisfactory, 67-80"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/grade_scale.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
