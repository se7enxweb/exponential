# Public holidays (`public_holidays`)

A list of public holidays with their dates and the regions where they apply.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `calendar3` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=public_holidays` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Dates: name, regions | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="public_holidays" custom:data="2027-01-01=New Year&#x27;s Day, all;2027-10-03=Day of German Unity, all"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/public_holidays.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
