# Workout log (`workout_log`)

A log of training sessions with date, activity, duration, distance and effort, with the totals below.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `journal-check` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=workout_log` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Sessions: activity, minutes, km, effort 1 to 10 | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="workout_log" custom:data="2027-01-03=Run, 45, 8.2, 6;2027-01-05=Bike, 90, 32, 5"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/workout_log.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
