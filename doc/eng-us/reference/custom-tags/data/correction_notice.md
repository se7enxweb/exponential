# Correction notice (`correction_notice`)

States that an article was corrected, when, and what was wrong, as a schema.org correction comment.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `pencil-square` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=correction_notice` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `CorrectionComment` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `date` | Corrected on | date | required |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="correction_notice" custom:date="2026-12-20"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/correction_notice.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
