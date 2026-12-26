# Related content (`related_content`)

Lists the content an object links to through its relations, such as further reading chosen by the editor.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `link-45deg` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=related_content` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `node` | Content | node | required |
| `limit` | Number of items | number | default `5`; 1–50 |
| `layout` | Layout | select | default `list`; `list` (List), `compact` (Compact list), `cards` (Cards), `table` (Table) |
| `show_date` | Show the date | boolean | default `true` |
| `show_intro` | Show the introduction | boolean | default `false` |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="related_content" custom:node="2"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/related_content.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
