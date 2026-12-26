# Lesson plan (`lesson_plan`)

The plan of one lesson: subject, grade, duration, objectives, materials and the course of the lesson inside.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `journal-text` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=lesson_plan` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Allowed child tags | `learning_objective`, `howto_step` |
| schema.org | `LearningResource` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `subject` | Subject | text | –100 |
| `grade` | Grade or age | text | –40 |
| `minutes` | Duration | number | 1–600 |
| `materials` | Materials | textarea | –1000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="lesson_plan" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/lesson_plan.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
