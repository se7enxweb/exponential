# Update note (`update_note`)

States that an article was updated after publication, when, and what was added or changed.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `arrow-clockwise` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=update_note` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `date` | Updated on | date | required |
| `time` | Time | text | –5 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="update_note" custom:date="2026-12-21"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/update_note.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
