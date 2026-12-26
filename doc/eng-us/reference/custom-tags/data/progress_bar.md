# Progress bar (`progress_bar`)

Shows how far a task or project has come, as a bar with the percentage in words.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `hourglass-split` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=progress_bar` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `label` | Label | text | required; –200 |
| `value` | Done | number | required; 0– |
| `max` | Total | number | default `100`; 0– |
| `variant` | Color | select | default `accent`; `accent` (Accent), `success` (Success), `warning` (Warning) |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="progress_bar" custom:label="Translation of the manual" custom:value="64"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/progress_bar.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
