# Race results (`race_results`)

The finishing order of a race with times, gaps and points, such as a marathon or a motor race.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `speedometer` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=race_results` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Finishers: time, team or country | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="race_results" custom:data="A. Runner=2:05:41, KEN;B. Fast=2:06:12, ETH"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/race_results.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
