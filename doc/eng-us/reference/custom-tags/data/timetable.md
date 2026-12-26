# Timetable (`timetable`)

A grid of times and days with what happens in each slot, such as classes, shifts or opening slots.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `calendar3` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=timetable` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `series` | Days or columns | text | required; –400 |
| `data` | Slots | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="timetable" custom:series="Mon,Tue,Wed" custom:data="08:00=Maths,English,Art;09:00=Biology,,Maths"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/timetable.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
