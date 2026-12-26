# Fixture list (`fixture_list`)

The coming matches of a team or competition with date, time, opponent and venue.

Each row is `date=time, match, venue`, with the date as YYYY-MM-DD.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `calendar3` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=fixture_list` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Fixtures: time, match, venue | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="fixture_list" custom:data="2027-02-06=19:30, FC North - City United, Stadium;2027-02-13=15:00, Riverside - FC North, River Park"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/fixture_list.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
