# TV series (`tv_series`)

A TV series with network, years, seasons and episodes, marked up as a schema.org TVSeries.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `display` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=tv_series` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `TVSeries` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `network` | Network or service | text | –100 |
| `first_year` | First aired | number | 1900–2200 |
| `last_year` | Last aired | number | 1900–2200 |
| `seasons` | Seasons | number | 1– |
| `episodes` | Episodes | number | 1– |
| `creator` | Created by | text | –200 |
| `genre` | Genre | text | –100 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="tv_series" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/tv_series.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
