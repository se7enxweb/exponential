# TV episode (`tv_episode`)

One episode of a TV series with its season, number, air date and director, marked up as a schema.org TVEpisode.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `play-fill` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=tv_episode` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `TVEpisode` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `series` | Series | text | required; –200 |
| `season` | Season | number | 0– |
| `episode` | Episode | number | 0– |
| `aired` | First aired | date |  |
| `director` | Director | text | –200 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="tv_episode" custom:title="Example" custom:series="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/tv_episode.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
