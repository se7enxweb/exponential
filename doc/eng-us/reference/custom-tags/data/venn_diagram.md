# Venn diagram (`venn_diagram`)

Shows how two groups overlap: the members of each group and of both.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `circle-half` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=venn_diagram` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `a_label` | First group | text | required; –60 |
| `a_count` | Only in the first group | number | default `0`; 0– |
| `b_label` | Second group | text | required; –60 |
| `b_count` | Only in the second group | number | default `0`; 0– |
| `both_count` | In both groups | number | default `0`; 0– |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="venn_diagram" custom:a_label="Read news" custom:b_label="Watch video"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/venn_diagram.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
