# A to Z index (`a_to_z_index`)

Lists the content below a folder alphabetically under its first letter, such as a lexicon or a staff directory.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `list` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=a_to_z_index` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `node` | Folder | node | required |
| `classes` | Content classes | text | –300 |
| `limit` | Number of items | number | default `200`; 1–1000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="a_to_z_index" custom:node="2" custom:classes="article, blog_post"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/a_to_z_index.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
