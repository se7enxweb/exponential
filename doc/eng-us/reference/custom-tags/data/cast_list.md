# Cast and crew (`cast_list`)

The cast and crew of a production: role or function and the person, such as for a play, film or concert.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `people` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=cast_list` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Roles with people | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="cast_list" custom:data="Hamlet=A. Actor;Ophelia=B. Actress;Director=C. Director"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/cast_list.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
