# Board game (`board_game`)

A board or card game with players, playing time, age, designer and publisher.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `puzzle` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=board_game` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `Game` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `players` | Players | text | –20 |
| `minutes` | Playing time | number | 1– |
| `age` | Age from | number | 0–99 |
| `designer` | Designer | text | –200 |
| `publisher` | Publisher | text | –200 |
| `year` | Year | number | 1000–9999 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="board_game" custom:title="Example" custom:players="2-4"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/board_game.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
