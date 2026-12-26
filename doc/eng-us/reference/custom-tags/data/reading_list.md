# Reading list (`reading_list`)

A curated list of further reading with a short introduction, such as books and articles on a topic.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `journal-text` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=reading_list` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Allowed child tags | `bibliography_entry` |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `level` | Level | select | default ``; `` (Any), `beginner` (Beginner), `intermediate` (Intermediate), `expert` (Expert) |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="reading_list"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/reading_list.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
