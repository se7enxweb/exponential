# Latest content (`latest_content`)

Lists the newest content anywhere below a folder and its subfolders, such as the latest news of a site.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `clock-history` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=latest_content` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `node` | Folder | node | required |
| `limit` | Number of items | number | default `5`; 1–50 |
| `classes` | Content classes | text | –300 |
| `layout` | Layout | select | default `list`; `list` (List), `compact` (Compact list), `cards` (Cards), `table` (Table) |
| `show_date` | Show the date | boolean | default `true` |
| `show_intro` | Show the introduction | boolean | default `false` |
| `show_author` | Show the author | boolean | default `false` |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="latest_content" custom:node="2" custom:classes="article, blog_post"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/latest_content.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
