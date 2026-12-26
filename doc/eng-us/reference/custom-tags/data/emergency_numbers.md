# Emergency numbers (`emergency_numbers`)

Emergency and help numbers with what they are for, each number a link that calls it on a phone.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `phone` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=emergency_numbers` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Services: number, what for | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="emergency_numbers" custom:data="Emergency=112, Fire, ambulance, police;Medical on call=116117, Doctor outside office hours"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/emergency_numbers.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
