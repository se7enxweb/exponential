# Artwork (`artwork_info`)

The label of an artwork: artist, year, medium, dimensions, collection and inventory number, marked up as a schema.org VisualArtwork.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `palette` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=artwork_info` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `VisualArtwork` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `artist` | Artist | text | required; –200 |
| `date` | Date | text | –60 |
| `medium` | Medium | text | –100 |
| `dimensions` | Dimensions | text | –100 |
| `collection` | Collection | text | –200 |
| `inventory` | Inventory number | text | –60 |
| `credit` | Credit line | text | –300 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="artwork_info" custom:title="Example" custom:artist="Example" custom:date="c. 1665" custom:medium="Oil on canvas" custom:dimensions="44.5 × 39 cm"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/artwork_info.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
