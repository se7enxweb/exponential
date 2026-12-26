# Keyword index (`keyword_list`)

Lists the keywords used in content, from the keyword field, each linked to the content that carries it.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `tags` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=keyword_list` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `node` | Below | node |  |
| `letter` | Starting with | text | –1 |
| `limit` | Number of items | number | default `30`; 1–200 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="keyword_list"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/keyword_list.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
