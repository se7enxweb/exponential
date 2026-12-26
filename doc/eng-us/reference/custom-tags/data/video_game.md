# Video game (`video_game`)

A video game with developer, publisher, platforms, year and age rating, marked up as a schema.org VideoGame.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `puzzle` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=video_game` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `VideoGame` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `developer` | Developer | text | –200 |
| `publisher` | Publisher | text | –200 |
| `platforms` | Platforms | text | –200 |
| `year` | Year | number | 1000–9999 |
| `age_rating` | Age rating | text | –20 |
| `players` | Players | text | –40 |
| `genre` | Genre | text | –100 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="video_game" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/video_game.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
