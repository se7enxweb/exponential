# Allergen information (`allergen_info`)

Marks which of the 14 major food allergens a dish or product contains or may contain, in text and not by symbol alone.

Use the keys `gluten`, `crustaceans`, `eggs`, `fish`, `peanuts`, `soy`, `milk`, `nuts`, `celery`, `mustard`, `sesame`, `sulphites`, `lupin` and `molluscs`, separated by commas.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `info-circle` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=allergen_info` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `contains` | Contains | text | –300 |
| `may_contain` | May contain traces of | text | –300 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="allergen_info" custom:contains="gluten, milk, eggs" custom:may_contain="nuts"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/allergen_info.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
