# Comment list (`comment_list`)

Lists the comments stored below a page, oldest first, with author and date.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `chat-left-dots` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=comment_list` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `node` | Page | node | required |
| `limit` | Number of items | number | default `20`; 1–200 |
| `classes` | Content classes | text | –300 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="comment_list" custom:node="2"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/comment_list.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
