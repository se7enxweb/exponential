# Movie (`movie`)

A film with director, year, running time, cast, country and age rating, marked up as a schema.org Movie.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `film` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=movie` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `Movie` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `director` | Director | text | –200 |
| `year` | Year | number | 1000–9999 |
| `minutes` | Running time | number | 1–1000 |
| `cast` | Starring | text | –400 |
| `country` | Country | text | –100 |
| `age_rating` | Age rating | text | –20 |
| `genre` | Genre | text | –100 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="movie" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/movie.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
