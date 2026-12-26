# World clock (`world_clock`)

Shows the current time in several places at once, such as the offices of a company.

Each row is `place=time zone`, with an IANA time zone name such as `Europe/Berlin`.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `globe2` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=world_clock` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |
| Script | `customtags/world_clock.js` (needed) |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Places with time zones | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="world_clock" custom:data="Berlin=Europe/Berlin;New York=America/New_York;Tokyo=Asia/Tokyo"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/world_clock.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
