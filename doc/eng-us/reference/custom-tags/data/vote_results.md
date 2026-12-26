# Vote results (`vote_results`)

The result of a vote or election: votes per option or candidate, their share, the turnout and whether a majority was reached.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `check2-square` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=vote_results` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Votes per option | textarea | required; –8000 |
| `electorate` | Eligible voters | number | 0– |
| `majority` | Majority needed | number | default `50`; 0–100 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="vote_results" custom:data="Yes=1840;No=1210;Abstained=95"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/vote_results.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
