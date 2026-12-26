# Bibliography entry (`bibliography_entry`)

One work in a bibliography: author, title, container, year, publisher, pages, DOI and address.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `bookmark` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=bibliography_entry` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| schema.org | `CreativeWork` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `author` | Author | text | required; –300 |
| `title` | Title | text | required; –200 |
| `container` | Journal or book | text | –300 |
| `year` | Year | number | 1000–9999 |
| `publisher` | Publisher | text | –200 |
| `pages` | Pages | text | –30 |
| `doi` | DOI | text | –200 |
| `url` | Address | url |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="bibliography_entry" custom:author="Berners-Lee, T." custom:title="Example" custom:year="1989"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/bibliography_entry.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
