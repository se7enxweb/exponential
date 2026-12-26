# Series (`series_info`)

Describes a series of books, films or events: its number of parts, years and the reading order.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `collection` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=series_info` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Allowed child tags | `timeline_entry`, `bibliography_entry` |
| schema.org | `CreativeWorkSeries` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `creator` | Created by | text | –200 |
| `parts` | Parts | number | 1– |
| `start` | From | number | 1000–9999 |
| `end` | To | number | 1000–9999 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="series_info" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/series_info.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
