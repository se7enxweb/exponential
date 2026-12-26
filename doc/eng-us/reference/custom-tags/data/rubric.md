# Rubric (`rubric`)

An assessment rubric: criteria in rows, levels in columns and the description of each level in the cells.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `table` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=rubric` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Criteria with one description per level | textarea | required; –8000 |
| `series` | Levels | text | required; –400 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="rubric" custom:data="Structure=Clear and logical, Mostly clear, Hard to follow;Evidence=Well supported, Some support, Little support" custom:series="Excellent, Good, Needs work"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/rubric.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
