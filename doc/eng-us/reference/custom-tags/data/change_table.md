# Change table (`change_table`)

Compares a before and an after value per row and computes the change and the change in percent.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `arrow-down-up` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=change_table` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Data | textarea | required; –8000 |
| `series` | Names of before and after | text | –200 |
| `unit` | Unit | text | –20 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="change_table" custom:data="Visitors=1200,1850;Orders=95,120;Returns=14,9" custom:series="2025,2026"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/change_table.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
