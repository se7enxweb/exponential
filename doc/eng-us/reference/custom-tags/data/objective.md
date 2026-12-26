# Objective (`objective`)

An objective with its owner and period; its key results are listed inside, with their progress.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `flag` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=objective` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Allowed child tags | `key_result` |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `owner` | Owner | text | –100 |
| `period` | Period | text | –60 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="objective" custom:period="Q1 2027"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/objective.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
