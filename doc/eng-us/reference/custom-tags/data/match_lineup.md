# Line-up (`match_lineup`)

The line-up of a team for a match: shirt number, player and position, with substitutes after them.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `people` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=match_lineup` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Shirt numbers: player, position | textarea | required; –8000 |
| `team` | Team | text | –100 |
| `formation` | Formation | text | –20 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="match_lineup" custom:data="1=A. Keeper, Goalkeeper;4=B. Back, Defender;10=C. Playmaker, Midfielder" custom:formation="4-3-3"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/match_lineup.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
