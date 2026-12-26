# Study program (`study_program`)

A degree program with its degree, duration, credits, language, start and admission, marked up as a schema.org EducationalOccupationalProgram.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `building` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=study_program` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `EducationalOccupationalProgram` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `provider` | University or school | text | –200 |
| `degree` | Degree | text | –100 |
| `semesters` | Duration in semesters | number | 1–20 |
| `credits` | Credits | number | 0– |
| `language` | Language | text | –60 |
| `start` | Start | text | –60 |
| `admission` | Admission | select | default `open`; `open` (Open), `restricted` (Restricted), `aptitude` (Aptitude test) |
| `deadline` | Application deadline | date |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="study_program" custom:title="Example" custom:degree="Master of Science" custom:start="Winter semester"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/study_program.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
