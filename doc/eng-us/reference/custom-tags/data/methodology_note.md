# Methodology note (`methodology_note`)

Explains how data was gathered: the method, the period, the sample size and the margin of error.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `info-circle` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=methodology_note` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `method` | Method | text | –300 |
| `period` | Period | text | –100 |
| `sample` | Sample size | number | 0– |
| `margin` | Margin of error | number | 0–100 |
| `conducted_by` | Conducted by | text | –200 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="methodology_note" custom:method="Online survey" custom:period="1 to 14 November 2026" custom:sample="1024"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/methodology_note.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
