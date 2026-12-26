# Content count (`content_count`)

An inline number of content objects below a folder, such as the number of recipes or open positions.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `123` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=content_count` |
| Inline | yes |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `node` | Folder | node | required |
| `classes` | Content classes | text | –300 |
| `label` | Label | text | –100 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="content_count" custom:node="2" custom:classes="article, blog_post" custom:label="recipes"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/content_count.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
