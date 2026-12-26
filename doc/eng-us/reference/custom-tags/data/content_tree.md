# Content tree (`content_tree`)

Shows the folders and pages below a node as a nested list, a few levels deep, such as a sitemap of a section.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `diagram-3` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=content_tree` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `node` | Folder | node | required |
| `depth` | Levels | number | default `2`; 1–4 |
| `classes` | Content classes | text | –300 |
| `limit` | Number of items | number | default `100`; 1–500 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="content_tree" custom:node="2" custom:classes="article, blog_post"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/content_tree.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
