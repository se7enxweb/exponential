# Trail (`trail_info`)

A hiking or cycling route with length, ascent, duration, difficulty, start and finish.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `signpost-split` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=trail_info` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `length` | Length | number | 0– |
| `ascent` | Ascent | number | 0– |
| `hours` | Duration | number | 0– |
| `difficulty` | Difficulty | select | default `moderate`; `easy` (Easy), `moderate` (Moderate), `difficult` (Difficult) |
| `start` | Start | text | –100 |
| `finish` | Finish | text | –100 |
| `circular` | Circular | boolean | default `false` |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="trail_info" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/trail_info.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
