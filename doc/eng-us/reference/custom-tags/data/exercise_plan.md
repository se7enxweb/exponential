# Exercise plan (`exercise_plan`)

A training plan with its goal, level and frequency; the exercises are listed inside.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `lightning` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=exercise_plan` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Allowed child tags | `howto_step`, `workout_set` |
| schema.org | `ExercisePlan` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `goal` | Goal | text | –200 |
| `level` | Level | select | default ``; `` (Any), `beginner` (Beginner), `intermediate` (Intermediate), `expert` (Expert) |
| `per_week` | Sessions per week | number | 1–14 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="exercise_plan"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/exercise_plan.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
