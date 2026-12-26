# Question with answers (`question_answer`)

A question asked by a reader with the answers given to it, marked up as a schema.org question and answer page.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `chat-left-dots` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=question_answer` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Allowed child tags | `qa_answer` |
| schema.org | `QAPage` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `author` | Asked by | text | –120 |
| `date` | Asked on | date |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="question_answer"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/question_answer.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
