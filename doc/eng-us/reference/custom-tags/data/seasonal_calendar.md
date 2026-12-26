# Seasonal calendar (`seasonal_calendar`)

Which months something is in season, such as fruit and vegetables or bird migration, as a table of the twelve months.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `calendar3` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=seasonal_calendar` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Items with their months (1 to 12) | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="seasonal_calendar" custom:data="Asparagus=4,5,6;Strawberries=5,6,7;Apples=8,9,10,11"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/seasonal_calendar.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
