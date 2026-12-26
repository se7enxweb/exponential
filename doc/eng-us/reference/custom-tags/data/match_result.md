# Match result (`match_result`)

The result of a match: both teams, the score, date, venue and competition, marked up as a schema.org SportsEvent.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `flag` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=match_result` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `home` | Home team | text | required; –200 |
| `away` | Away team | text | required; –200 |
| `home_score` | Home score | number | 0– |
| `away_score` | Away score | number | 0– |
| `date` | Date | date |  |
| `venue` | Venue | text | –100 |
| `competition` | Competition | text | –100 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="match_result" custom:home="Example" custom:away="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/match_result.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
