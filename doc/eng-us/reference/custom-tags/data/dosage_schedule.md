# Dosage schedule (`dosage_schedule`)

When to take which medicine: morning, noon, evening and night, with notes, such as from a medication plan.

The tag states facts; it is no substitute for advice from a professional.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `clock` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=dosage_schedule` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Medicines: morning, noon, evening, night, note | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="dosage_schedule" custom:data="Ibuprofen 400 mg=1,0,1,0,with food;Vitamin D=1,0,0,0,"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/dosage_schedule.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
