# Exercise (`workout_set`)

One exercise of a training plan with sets, repetitions, load and rest.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `arrow-repeat` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=workout_set` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Exercise | text | required; –200 |
| `sets` | Sets | number | 1–50 |
| `reps` | Repetitions | text | –20 |
| `load` | Load | text | –20 |
| `rest` | Rest in seconds | number | 0–600 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="workout_set" custom:title="Example" custom:reps="10-12" custom:load="20 kg"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/workout_set.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
