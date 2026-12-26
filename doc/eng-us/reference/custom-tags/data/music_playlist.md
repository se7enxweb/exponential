# Playlist (`music_playlist`)

A list of music tracks in order, such as a radio show or an event set, marked up as a schema.org MusicPlaylist.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `list-ul` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=music_playlist` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Allowed child tags | `music_track` |
| schema.org | `MusicPlaylist` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="music_playlist"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/music_playlist.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
