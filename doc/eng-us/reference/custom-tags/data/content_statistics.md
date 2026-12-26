# Content statistics (`content_statistics`)

A table of how many content objects of each class lie below a folder, such as articles, images and files.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `bar-chart-line` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=content_statistics` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `node` | Folder | node | required |
| `classes` | Content classes | text | required; –300 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="content_statistics" custom:node="2" custom:classes="article, image, file"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/content_statistics.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
