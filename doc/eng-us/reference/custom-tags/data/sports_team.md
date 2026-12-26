# Sports team (`sports_team`)

A team with its sport, league, home ground, coach and founding year, marked up as a schema.org SportsTeam.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `people` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=sports_team` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `SportsTeam` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `sport` | Sport | text | –60 |
| `league` | League | text | –100 |
| `ground` | Home ground | text | –100 |
| `coach` | Coach | text | –100 |
| `founded` | Founded | number | 1800–2200 |
| `url` | Website | url |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="sports_team" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/sports_team.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
