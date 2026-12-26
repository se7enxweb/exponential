# Music track (`music_track`)

One track of an album or playlist with its number, artist and length.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `play-fill` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=music_track` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `number` | Number | number | 1–999 |
| `title` | Title | text | required; –200 |
| `artist` | Artist | text | –200 |
| `length` | Length | text | –8 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="music_track" custom:title="Example" custom:length="3:45"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/music_track.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
