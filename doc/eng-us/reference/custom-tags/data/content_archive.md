# Archive by month (`content_archive`)

Lists the content below a folder grouped by the month it was published, such as a blog archive.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `archive` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=content_archive` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `node` | Folder | node | required |
| `classes` | Content classes | text | –300 |
| `limit` | Number of items | number | default `50`; 1–300 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="content_archive" custom:node="2" custom:classes="article, blog_post"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/content_archive.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
