# Review date (`last_reviewed`)

States when the content was last checked by an expert, and by whom, such as for medical or legal pages.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `clipboard-check` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=last_reviewed` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `date` | Reviewed on | date | required |
| `reviewer` | Reviewed by | text | –200 |
| `next` | Next review | date |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="last_reviewed" custom:date="2026-11-30" custom:reviewer="Dr. A. Example"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/last_reviewed.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
