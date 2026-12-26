# Music album (`music_album`)

A music album with artist, label, release year, tracks and running time, marked up as a schema.org MusicAlbum.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `collection-play` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=music_album` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Allowed child tags | `music_track` |
| schema.org | `MusicAlbum` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `artist` | Artist | text | required; –200 |
| `label` | Label | text | –100 |
| `year` | Year | number | 1000–9999 |
| `tracks` | Tracks | number | 1– |
| `minutes` | Running time | number | 1– |
| `genre` | Genre | text | –100 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="music_album" custom:title="Example" custom:artist="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/music_album.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
