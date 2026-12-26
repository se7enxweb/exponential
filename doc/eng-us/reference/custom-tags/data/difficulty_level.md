# Difficulty level (`difficulty_level`)

Shows a level on a short scale, such as the difficulty of a recipe, a hike or a course.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `sliders` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=difficulty_level` |
| Inline | yes |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail (own template), print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `level` | Level | number | required; 1–10 |
| `max` | Number of levels | number | default `3`; 2–10 |
| `label` | Name of the level | text | –60 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="difficulty_level" custom:level="2" custom:label="Medium"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/difficulty_level.tpl` and `.../ezxmltags/email/difficulty_level.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
