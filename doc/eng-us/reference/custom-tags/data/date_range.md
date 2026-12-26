# Date range (`date_range`)

An inline span from a start date to an end date, written compactly and machine readable.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `calendar3` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=date_range` |
| Inline | yes |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `start` | From | date | required |
| `end` | To | date | required |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="date_range" custom:start="2027-03-12" custom:end="2027-03-14"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/date_range.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
