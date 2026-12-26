# Answer (`qa_answer`)

One answer to a question, with its author, date and votes; an accepted answer is marked as such.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `reply` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=qa_answer` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `author` | Author | text | –120 |
| `date` | Date | date |  |
| `votes` | Votes | number | 0– |
| `accepted` | Accepted answer | boolean | default `false` |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="qa_answer"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/qa_answer.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
