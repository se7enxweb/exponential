# Records (`record_list`)

A list of records with the holder, the mark, the date and the place, such as club or world records.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `stars` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=record_list` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Disciplines: mark, holder, date, place | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="record_list" custom:data="100 m=9.58 s, U. Bolt, 2009-08-16, Berlin"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/record_list.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
