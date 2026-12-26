# Standings table (`standings_table`)

The standings of a league or competition: rank, team, games played, won, drawn, lost and points.

Each row is `team=played,won,drawn,lost`, in the order of the standings; the points are computed.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `list-task` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=standings_table` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Teams | textarea | required; –8000 |
| `win_points` | Points for a win | number | default `3`; 0–10 |
| `draw_points` | Points for a draw | number | default `1`; 0–10 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="standings_table" custom:data="FC North=10,7,2,1;City United=10,6,3,1;Riverside=10,5,1,4"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/standings_table.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
